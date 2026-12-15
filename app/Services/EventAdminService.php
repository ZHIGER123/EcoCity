<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use App\Models\User;
use App\Notifications\EventDetailsChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Создание и редактирование мероприятий (п. 7.6).
 */
class EventAdminService
{
    public function __construct(
        private readonly EventImageService $images,
        private readonly AuditLogger $audit,
        private readonly WaitlistService $waitlist,
    ) {}

    public function create(StoreEventRequest $request, User $actor): Event
    {
        $data = $request->safe()->except(['image']);

        return DB::transaction(function () use ($request, $data, $actor): Event {
            $event = new Event($data);
            $event->status = EventStatus::Draft;

            if ($request->hasFile('image')) {
                $event->fill($this->images->store($request->file('image')));
            }

            $event->save();

            $this->audit->log($actor, 'event_created', 'event', $event->id, null, $event->only([
                'title', 'activity_direction_id', 'starts_at', 'ends_at', 'max_participants', 'status',
            ]));

            return $event;
        });
    }

    public function update(Event $event, UpdateEventRequest $request, User $actor): Event
    {
        // Оптимистическая блокировка (п. 7.6): если запись изменилась
        // с момента открытия формы — изменения не сохраняются.
        if ((int) $request->input('version') !== (int) $event->version) {
            throw ValidationException::withMessages([
                'version' => __('messages.optimistic_lock'),
            ]);
        }

        $data = $request->safe()->except(['image', 'remove_image', 'version']);
        $old = $event->only(array_keys($data));

        $this->assertEditability($event, $data);

        return DB::transaction(function () use ($event, $request, $data, $old, $actor): Event {
            if ($request->boolean('remove_image')) {
                $this->images->deleteFor($event);
                $event->image_preview_path = null;
                $event->image_full_path = null;
            }

            if ($request->hasFile('image')) {
                $event->fill($this->images->replace($event, $request->file('image')));
            }

            $event->fill($data);
            $event->version = $event->version + 1;
            $event->save();

            $this->audit->log($actor, 'event_updated', 'event', $event->id, $old, $event->only(array_keys($data)));

            // Увеличение лимита при открытой регистрации — обработка
            // листа ожидания в той же транзакции (п. 8.3).
            if ($event->status === EventStatus::RegistrationOpen
                && (int) $data['max_participants'] > (int) ($old['max_participants'] ?? 0)) {
                $this->waitlist->process($event);
            }

            // Дата, время или адрес изменились — уведомить участников
            // команд с подтверждённой регистрацией (п. 9.1).
            $detailsChanged = collect(['starts_at', 'ends_at', 'address'])
                ->contains(fn (string $field): bool => $event->$field != ($old[$field] ?? null));

            if ($detailsChanged && $event->confirmedRegistrations()->exists()) {
                DB::afterCommit(function () use ($event): void {
                    $this->notifyConfirmedParticipants($event);
                });
            }

            return $event;
        });
    }

    /** Удаление разрешено только в статусе «Черновик» (п. 7.5, политика Event). */
    public function delete(Event $event, User $actor): void
    {
        $this->images->deleteFor($event);
        $event->delete();

        $this->audit->log($actor, 'event_deleted', 'event', $event->id, $event->only(['title', 'status']), null);
    }

    /**
     * Ограничения правок по статусам (п. 7.6):
     *  - «Регистрация закрыта», «Завершено», «Отменено» — нельзя менять
     *    дату/время проведения и лимит участников;
     *  - «Регистрация открыта»/«закрыта» — нельзя уменьшить лимит
     *    ниже уже занятых мест.
     *
     * @param  array<string, mixed>  $data
     */
    private function assertEditability(Event $event, array $data): void
    {
        $lockedStatuses = [
            EventStatus::RegistrationClosed,
            EventStatus::Completed,
            EventStatus::Cancelled,
        ];

        if (in_array($event->status, $lockedStatuses, true)) {
            $lockedFields = ['starts_at', 'ends_at', 'max_participants'];

            foreach ($lockedFields as $field) {
                if ($data[$field] != $event->$field) {
                    throw ValidationException::withMessages([
                        $field => __('messages.event_details_locked'),
                    ]);
                }
            }
        }

        $openStatuses = [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed];

        if (in_array($event->status, $openStatuses, true)) {
            $taken = $event->takenSeats();
            $newLimit = (int) $data['max_participants'];

            if ($newLimit < $taken) {
                throw ValidationException::withMessages([
                    'max_participants' => __('messages.limit_below_taken', ['taken' => $taken]),
                ]);
            }

            // Увеличение лимита при открытой регистрации запускает
            // обработку листа ожидания — точка интеграции модуля E (п. 8.3).
        }
    }

    private function notifyConfirmedParticipants(Event $event): void
    {
        $event->confirmedRegistrations()
            ->with('team.activeMemberships.user')
            ->get()
            ->each(fn ($registration) => $registration->team?->activeMemberships
                ->each(fn ($membership) => $membership->user?->notify(new EventDetailsChanged($event))));
    }
}
