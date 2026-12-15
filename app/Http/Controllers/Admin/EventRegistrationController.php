<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Исключение команды из мероприятия администратором (п. 7.4):
 * причина обязательна.
 */
class EventRegistrationController extends Controller
{
    public function exclude(Request $request, Event $event, EventRegistration $registration): RedirectResponse
    {
        $this->authorize('changeStatus', Event::class);

        // Регистрация обязана принадлежать этому мероприятию (проверка владения ID).
        abort_unless($registration->event_id === $event->id, 404);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        app(EventStatusService::class)->excludeRegistration(
            $event,
            $registration,
            $validated['reason'],
            $request->user(),
        );

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('messages.excluded_from_event'));
    }
}
