<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Notifications\RegistrationConfirmed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Лист ожидания (п. 8.3). Очередь FIFO по времени постановки;
 * обработка выполняется ВНУТРИ транзакции вызывающего кода —
 * при освобождении мест (отмена регистрации, исключение команды,
 * выход/исключение участника, увеличение лимита).
 */
class WaitlistService
{
    /**
     * Просматривает очередь мероприятия. Каждая команда, весь состав
     * которой помещается в текущие свободные места и для которой
     * выполняются остальные правила (в том числе отсутствие пересечений
     * по времени), получает статус «Подтверждена»; не помещающаяся
     * сохраняет свою позицию, и обработка продолжается дальше (п. 8.3).
     *
     * @param  Collection<int, EventRegistration>  &$confirmed  наполняется подтверждёнными из листа
     */
    public function process(Event $event, Collection &$confirmed = new Collection): void
    {
        // Блокировка строки мероприятия: параллельные подтверждения
        // не превышают лимит (п. 8.2).
        $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

        // Лист ожидания обрабатывается, только пока регистрация открыта;
        // при закрытии он истекает отдельным механизмом (п. 8.3).
        if ($event->status !== EventStatus::RegistrationOpen) {
            return;
        }

        $free = $event->freeSeats($event->occupiedSeatsByPeople());
        $minTeamSize = (int) config('ecocity.min_team_size');

        foreach ($event->registrations()->waitlistOrdered()->get() as $registration) {
            $team = $registration->team;
            $membersCount = $team->activeMemberships()->count();

            // П. 8.4 п. 6: учитываемый размер команды в листе ожидания актуален.
            if ($membersCount !== (int) $registration->team_size) {
                $registration->forceFill(['team_size' => $membersCount])->save();
            }

            if ($membersCount < $minTeamSize || $membersCount > $free) {
                continue;
            }

            if ($this->hasTimeConflict($event, $team)) {
                continue;
            }

            $registration->forceFill(['status' => RegistrationStatus::Confirmed])->save();
            $registration->syncParticipants($team);

            $free -= $membersCount;
            $confirmed->push($registration);
        }

        if ($confirmed->isNotEmpty()) {
            // Уведомления капитану и участникам — после фиксации транзакции (п. 9.1).
            DB::afterCommit(function () use ($confirmed): void {
                $confirmed->each(fn (EventRegistration $registration) => $this->notifyParticipants($registration));
            });
        }
    }

    /** Пересечение по времени с другой действующей регистрацией команды (п. 8.1). */
    public function hasTimeConflict(Event $event, Team $team): bool
    {
        return $team->registrations()
            ->active()
            ->where('event_id', '!=', $event->id)
            ->whereHas('event', fn ($q) => $q
                ->where('starts_at', '<', $event->ends_at)
                ->where('ends_at', '>', $event->starts_at))
            ->exists();
    }

    private function notifyParticipants(EventRegistration $registration): void
    {
        $registration->team->activeMemberships()->with('user')->get()
            ->each(fn ($membership) => $membership->user?->notify(
                new RegistrationConfirmed($registration->event, $registration->team->name),
            ));
    }
}
