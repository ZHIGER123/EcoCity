<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;

/**
 * Изменение состава зарегистрированной команды (раздел 8.4).
 * Модуль E перенесёт сюда полный подсчёт мест и обработку листа ожидания;
 * пока реализованы проверки по текущим данным регистраций:
 *  - при закрытой регистрации подтверждённая регистрация блокирует операцию;
 *  - при увеличении состава проверяется лимит участников мероприятия.
 */
class RosterChangeService
{
    /**
     * Вызывается после выхода/исключения участника: состав уменьшился.
     * Для подтверждённых регистраций на мероприятия с открытой регистрацией
     * состав обновляется; при падении ниже min_team_size при подтверждённой
     * регистрации операция блокируется.
     */
    public function afterMemberLeft(Team $team, User $member): void
    {
        $team->registrations()
            ->active()
            ->with('event')
            ->get()
            ->each(fn (EventRegistration $registration) => $this->onShrink($registration));
    }

    /**
     * Вызывается после вступления (одобрение заявки, приглашение).
     */
    public function afterMemberJoined(Team $team, User $member): void
    {
        $team->registrations()
            ->active()
            ->with('event')
            ->get()
            ->each(fn (EventRegistration $registration) => $this->onGrow($registration));
    }

    private function onShrink(EventRegistration $registration): void
    {
        $event = $registration->event;

        // П. 8.4 п. 1: регистрация закрыта — изменение состава блокируется
        // (кроме мероприятий в статусах «Завершено» и «Отменено»).
        $this->assertRegistrationOpen($registration);

        $membersCount = $registration->team->activeMemberships()->count();

        // Подтверждённая регистрация не может опускаться ниже min_team_size (п. 8.4 п. 4).
        if ($registration->status === RegistrationStatus::Confirmed
            && $membersCount < (int) config('ecocity.min_team_size')) {
            throw new MembershipException(__('messages.too_few_participants', [
                'min' => (int) config('ecocity.min_team_size'),
            ]));
        }

        // Лист ожидания: обновляем учитываемый размер команды (п. 8.4 п. 6).
        $registration->forceFill(['team_size' => $membersCount])->save();
    }

    private function onGrow(EventRegistration $registration): void
    {
        $event = $registration->event;

        // П. 8.4 п. 1: изменение состава при закрытой регистрации блокируется.
        $this->assertRegistrationOpen($registration);

        $membersCount = $registration->team->activeMemberships()->count();

        // Рост состава блокируется, если подтверждённая регистрация
        // превысила бы лимит участников мероприятия (п. 8.4 п. 3).
        if ($registration->status === RegistrationStatus::Confirmed) {
            $occupied = $this->occupiedPlaces($event);
            $this->assertRosterLimit($event, $occupied, 1);
        }

        $registration->forceFill(['team_size' => $membersCount])->save();
    }

    /**
     * П. 8.4 п. 1: если регистрация на мероприятие закрыта, мероприятие
     * завершено или отменено, а регистрация подтверждена — операция блокируется.
     * Мероприятия в статусах «Завершено» и «Отменено» на изменение состава
     * не влияют — их проверки пропускаются.
     */
    private function assertRegistrationOpen(EventRegistration $registration): void
    {
        $event = $registration->event;

        // Завершённые и отменённые мероприятия на изменение состава не влияют (п. 8.4 п. 1).
        if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
            return;
        }

        // Проверка статуса и времени дублируется при каждой операции (п. 8.1).
        if (! $event->status->acceptsRegistrations(now(), $event->registration_starts_at, $event->registration_ends_at)) {
            throw new MembershipException(__('messages.roster_registration_closed', [
                'event' => $event->title,
            ]));
        }
    }

    /**
     * Занятые места мероприятия — по людям подтверждённых регистраций (п. 8.2).
     * Полная версия с FOR UPDATE приходит с модулем E; здесь — корректный
     * подсчёт по текущим данным.
     */
    private function occupiedPlaces(Event $event): int
    {
        return \App\Models\RegistrationParticipant::query()
            ->whereIn('registration_id', $event->registrations()->where('status', RegistrationStatus::Confirmed->value)->select('id'))
            ->count();
    }

    private function assertRosterLimit(Event $event, int $occupied, int $adding): void
    {
        $available = max(0, $event->max_participants - $occupied);

        if ($adding > $available) {
            throw new MembershipException(__('messages.roster_limit_exceeded', [
                'event' => $event->title,
                'available' => $available,
                'required' => $adding,
            ]));
        }
    }
}
