<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\User;

/**
 * Изменение состава зарегистрированной команды (п. 8.4).
 * Вызывается после любого изменения состава (одобрение заявки,
 * присоединение по приглашению, исключение, выход, блокировка,
 * расформирование) ВНУТРИ транзакции операции: либо все проверки
 * и изменения выполняются полностью, либо операция откатывается.
 */
class RosterChangeService
{
    public function __construct(
        private readonly WaitlistService $waitlist,
    ) {}

    /**
     * Вызывается после выхода/исключения/блокировки участника: состав уменьшился.
     */
    public function afterMemberLeft(Team $team, User $member): void
    {
        $this->handle($team, shrink: true);
    }

    /**
     * Вызывается после вступления (одобрение заявки, приглашение): состав вырос.
     */
    public function afterMemberJoined(Team $team, User $member): void
    {
        $this->handle($team, shrink: false);
    }

    /**
     * Правила п. 8.4 для каждой действующей регистрации команды.
     * Мероприятия в статусах «Завершено» и «Отменено» на изменение
     * состава не влияют — их регистрации пропускаются (п. 8.4 п. 1).
     */
    private function handle(Team $team, bool $shrink): void
    {
        $registrations = $team->registrations()->active()->with('event')->get();

        foreach ($registrations as $registration) {
            $event = $registration->event;

            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }

            if ($registration->status === RegistrationStatus::Confirmed) {
                $this->handleConfirmed($registration, $team, $shrink);
            } else {
                // Регистрация в листе ожидания: обновляется только
                // учитываемый размер команды (п. 8.4 п. 6).
                $this->syncTeamSize($registration, $team);
            }
        }
    }

    private function handleConfirmed(EventRegistration $registration, Team $team, bool $shrink): void
    {
        $event = $registration->event;

        // П. 8.4 п. 1: регистрация закрыта (статус или истёкшее окно),
        // а регистрация команды подтверждена — операция блокируется.
        // Проверка времени дублируется при каждой операции (п. 8.1).
        if (! $event->status->acceptsRegistrations(
            now(),
            $event->registration_starts_at,
            $event->registration_ends_at,
        )) {
            throw new MembershipException(__('messages.roster_registration_closed', [
                'event' => $event->title,
            ]));
        }

        $membersCount = $team->activeMemberships()->count();

        if ($shrink) {
            // П. 8.4 п. 4: падение ниже min_team_size при подтверждённой
            // регистрации блокирует операцию.
            $minTeamSize = (int) config('ecocity.min_team_size');

            if ($membersCount < $minTeamSize) {
                throw new MembershipException(__('messages.too_few_participants', ['min' => $minTeamSize]));
            }

            // П. 8.4 п. 2: состав участников регистрации обновляется,
            // занятые места пересчитываются.
            $this->syncTeamSize($registration, $team);
            $registration->syncParticipants($team);

            // П. 8.4 п. 5: места освободились — обработка листа ожидания.
            $this->waitlist->process($event);
        } else {
            // П. 8.4 п. 3: рост состава — проверка лимита участников;
            // сообщение называет мероприятие и дефицит мест.
            $free = $event->freeSeats($event->occupiedSeatsByPeople());

            if ($membersCount > $free) {
                throw new MembershipException(__('messages.roster_limit_exceeded', [
                    'event' => $event->title,
                    'available' => $free,
                    'required' => $membersCount,
                ]));
            }

            $this->syncTeamSize($registration, $team);
            $registration->syncParticipants($team);
        }
    }

    private function syncTeamSize(EventRegistration $registration, Team $team): void
    {
        $membersCount = $team->activeMemberships()->count();

        if ($membersCount !== (int) $registration->team_size) {
            $registration->forceFill(['team_size' => $membersCount])->save();
        }
    }
}
