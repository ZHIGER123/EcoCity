<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;
use App\Notifications\RegistrationConfirmed;
use App\Support\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Регистрация команд на мероприятия (п. 8.1, 8.2).
 * Подтверждение выполняется в транзакции с блокировкой строки мероприятия
 * (SELECT ... FOR UPDATE): при одновременной регистрации нескольких команд
 * лимит не превышается. Места считаются по людям (п. 8.2).
 */
class EventRegistrationService
{
    public function __construct(
        private readonly WaitlistService $waitlist,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Регистрация команды капитаном (п. 8.1): при достатке мест —
     * автоподтверждение; при недостатке — исключение с предложением
     * листа ожидания (отдельным действием).
     */
    public function register(Event $event, Team $team, User $captain): EventRegistration
    {
        return DB::transaction(function () use ($event, $team, $captain): EventRegistration {
            // Блокировка строки мероприятия на всё время проверки и записи (п. 8.2).
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            $this->assertRegistrationWindow($event);
            $this->assertNoActiveRegistration($event, $team);

            $membersCount = $team->activeMemberships()->count();
            $this->assertMinTeamSize($membersCount);
            $this->assertNoTimeConflict($event, $team);

            $free = $event->freeSeats($event->occupiedSeatsByPeople());

            if ($membersCount > $free) {
                // Мест недостаточно — регистрация не подтверждается;
                // капитану предлагается встать в лист ожидания (п. 8.1).
                throw ValidationException::withMessages([
                    'seats' => __('messages.not_enough_places', [
                        'required' => $membersCount,
                        'available' => $free,
                    ]),
                ]);
            }

            $registration = EventRegistration::query()->create([
                'event_id' => $event->id,
                'team_id' => $team->id,
                'status' => RegistrationStatus::Confirmed,
                'team_size' => $membersCount,
            ]);

            // Снимок состава (п. 8.5): пока регистрация открыта — синхронен.
            $registration->syncParticipants($team);

            $this->audit->log($captain, 'event_registration_created', 'event_registration', $registration->id, null, [
                'event_id' => $event->id,
                'team_id' => $team->id,
                'status' => RegistrationStatus::Confirmed->value,
                'team_size' => $membersCount,
            ]);

            // Все участники команды получают уведомление (п. 9.1).
            DB::afterCommit(fn () => $this->notifyParticipants($registration));

            return $registration;
        });
    }

    /**
     * Встать в лист ожидания (п. 8.1, 8.3) — отдельное действие капитана
     * после отказа по недостатку мест.
     */
    public function joinWaitlist(Event $event, Team $team, User $captain): EventRegistration
    {
        return DB::transaction(function () use ($event, $team, $captain): EventRegistration {
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            $this->assertRegistrationWindow($event);
            $this->assertNoActiveRegistration($event, $team);

            $membersCount = $team->activeMemberships()->count();
            $this->assertMinTeamSize($membersCount);
            $this->assertNoTimeConflict($event, $team);

            $registration = EventRegistration::query()->create([
                'event_id' => $event->id,
                'team_id' => $team->id,
                'status' => RegistrationStatus::Waitlist,
                'team_size' => $membersCount,
                'waitlisted_at' => now(),
            ]);

            $this->audit->log($captain, 'event_registration_waitlisted', 'event_registration', $registration->id, null, [
                'event_id' => $event->id,
                'team_id' => $team->id,
                'team_size' => $membersCount,
            ]);

            return $registration;
        });
    }

    /**
     * Отмена регистрации (или выход из листа ожидания) капитаном,
     * пока регистрация на мероприятие открыта (п. 8.1). При закрытой
     * регистрации отменить участие может только администратор —
     * через исключение с причиной (п. 7.4).
     */
    public function cancel(EventRegistration $registration, User $actor): void
    {
        DB::transaction(function () use ($registration, $actor): void {
            $registration = EventRegistration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            $event = Event::query()->whereKey($registration->event_id)->lockForUpdate()->firstOrFail();

            // Проверка времени дублируется при каждой операции (п. 8.1).
            if (! $event->status->acceptsRegistrations(
                now(),
                $event->registration_starts_at,
                $event->registration_ends_at,
            )) {
                throw ValidationException::withMessages([
                    'registration' => __('messages.registration_closed', ['event' => $event->title]),
                ]);
            }

            $old = ['status' => $registration->status->value];
            $registration->forceFill(['status' => RegistrationStatus::CancelledByTeam])->save();

            // Места освободились — лист ожидания обрабатывается
            // в той же транзакции (п. 8.3).
            $this->waitlist->process($event);

            $this->audit->log($actor, 'event_registration_cancelled', 'event_registration', $registration->id, $old, [
                'status' => RegistrationStatus::CancelledByTeam->value,
            ]);
        });
    }

    /** Статус и окно регистрации проверяются при каждой операции (п. 8.1). */
    private function assertRegistrationWindow(Event $event): void
    {
        if (! $event->status->acceptsRegistrations(
            now(),
            $event->registration_starts_at,
            $event->registration_ends_at,
        )) {
            $notStartedYet = now()->lessThan($event->registration_starts_at);

            throw ValidationException::withMessages([
                'event' => $notStartedYet
                    // Регистрация ещё не началась (Приложение Б).
                    ? __('messages.registration_not_started', [
                        'event' => $event->title,
                        'datetime' => Format::datetime($event->registration_starts_at),
                    ])
                    // Регистрация закрыта (Приложение Б).
                    : __('messages.registration_closed', ['event' => $event->title]),
            ]);
        }
    }

    /** Одна действующая регистрация на команду-мероприятие (п. 8.1). */
    private function assertNoActiveRegistration(Event $event, Team $team): void
    {
        $exists = $team->registrations()
            ->active()
            ->where('event_id', $event->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'team' => __('messages.already_registered', ['team' => $team->name]),
            ]);
        }
    }

    private function assertMinTeamSize(int $membersCount): void
    {
        $min = (int) config('ecocity.min_team_size');

        if ($membersCount < $min) {
            throw ValidationException::withMessages([
                'team' => __('messages.too_few_participants', ['min' => $min]),
            ]);
        }
    }

    /** Пересечение по времени с другой действующей регистрацией команды (п. 8.1). */
    private function assertNoTimeConflict(Event $event, Team $team): void
    {
        if ($this->waitlist->hasTimeConflict($event, $team)) {
            $conflict = $team->registrations()
                ->active()
                ->where('event_id', '!=', $event->id)
                ->whereHas('event', fn ($q) => $q
                    ->where('starts_at', '<', $event->ends_at)
                    ->where('ends_at', '>', $event->starts_at))
                ->with('event')
                ->first();

            throw ValidationException::withMessages([
                'event' => __('messages.time_conflict', [
                    'team' => $team->name,
                    'event' => $conflict?->event?->title ?? '',
                ]),
            ]);
        }
    }

    private function notifyParticipants(EventRegistration $registration): void
    {
        $registration->team->activeMemberships()->with('user')->get()
            ->each(fn ($membership) => $membership->user?->notify(
                new RegistrationConfirmed($registration->event, $registration->team->name),
            ));
    }
}
