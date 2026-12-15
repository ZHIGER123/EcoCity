<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Http\Requests\EventRegistrationActionRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;

/**
 * Действия капитана с регистрацией команды на мероприятие (п. 8.1):
 * регистрация, встать в лист ожидания, отмена. Право — капитан своей
 * команды, проверяется через Policy (EventRegistrationActionRequest).
 */
class EventRegistrationController extends Controller
{
    /** Регистрация команды: автоподтверждение при достатке мест. */
    public function store(EventRegistrationActionRequest $request, Event $event, EventRegistrationService $service): RedirectResponse
    {
        $team = $request->user()->activeTeam;

        $service->register($event, $team, $request->user());

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('messages.registration_created', ['event' => $event->title]));
    }

    /** Встать в лист ожидания — отдельное действие (п. 8.1, 8.3). */
    public function joinWaitlist(EventRegistrationActionRequest $request, Event $event, EventRegistrationService $service): RedirectResponse
    {
        $team = $request->user()->activeTeam;

        $registration = $service->joinWaitlist($event, $team, $request->user());

        // Позиция FIFO: сколько очередей встали не позже (п. 8.3).
        $position = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlist->value)
            ->where('waitlisted_at', '<=', $registration->waitlisted_at)
            ->count();

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('messages.waitlist_joined', [
                'event' => $event->title,
                'position' => $position,
            ]));
    }

    /** Отмена регистрации (или выход из листа ожидания) капитаном (п. 8.1). */
    public function cancel(EventRegistrationActionRequest $request, Event $event, EventRegistration $registration, EventRegistrationService $service): RedirectResponse
    {
        // Регистрация обязана принадлежать этому мероприятию (проверка владения ID).
        abort_unless($registration->event_id === $event->id, 404);

        $service->cancel($registration, $request->user());

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('messages.registration_cancelled', ['event' => $event->title]));
    }
}
