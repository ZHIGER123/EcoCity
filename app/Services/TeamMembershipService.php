<?php

namespace App\Services;

use App\Enums\MembershipLeaveReason;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Членство в команде: выход, исключение, передача капитанства,
 * расформирование (п. 6.5). Любое изменение состава проходит
 * проверки раздела 8.4 — их выполняет RosterChangeService.
 */
class TeamMembershipService
{
    public function __construct(
        private readonly RosterChangeService $roster,
    ) {
    }

    /**
     * Выход участника из команды.
     * Капитан с другими участниками выйти не может — сначала передаёт
     * капитанство (п. 6.5, тест 12.1 №14). Единственный участник при выходе
     * расформировывает команду: регистрации отменяются по правилам раздела 8,
     * заявки аннулируются, приглашения отзываются.
     */
    public function leave(User $user, Team $team): void
    {
        DB::transaction(function () use ($user, $team): void {
            $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($team->captain_id === $user->id) {
                $otherMembers = $team->activeMemberships()
                    ->where('user_id', '!=', $user->id)
                    ->count();

                if ($otherMembers > 0) {
                    throw new MembershipException(__('messages.captain_cannot_leave'));
                }

                // Единственный участник — команда расформировывается (п. 6.5).
                $this->dissolve($team);

                return;
            }

            $membership = $this->activeMembership($team, $user);

            $membership->forceFill([
                'left_at' => now(),
                'leave_reason' => MembershipLeaveReason::Voluntary,
            ])->save();

            // Проверки раздела 8.4 для действующих регистраций команды.
            $this->roster->afterMemberLeft($team, $user);
        });
    }

    /**
     * Исключение участника капитаном (кроме себя, п. 6.5).
     */
    public function remove(User $captain, Team $team, User $member): void
    {
        DB::transaction(function () use ($team, $member): void {
            $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($team->captain_id === $member->id) {
                // Капитан не может исключить себя (п. 6.5).
                throw new MembershipException(__('messages.captain_cannot_leave'));
            }

            $membership = $this->activeMembership($team, $member);

            $membership->forceFill([
                'left_at' => now(),
                'leave_reason' => MembershipLeaveReason::RemovedByCaptain,
            ])->save();

            $this->roster->afterMemberLeft($team, $member);

            $member->notify(new \App\Notifications\MemberRemoved($team));
        });
    }

    /**
     * Передача капитанства участнику своей команды с подтверждением
     * текущим паролем капитана (п. 6.5).
     */
    public function transferCaptaincy(User $currentCaptain, Team $team, User $newCaptain, string $password): void
    {
        DB::transaction(function () use ($currentCaptain, $team, $newCaptain, $password): void {
            $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($team->captain_id !== $currentCaptain->id) {
                throw new MembershipException(__('messages.captain_cannot_leave'));
            }

            // Пароль проверяется на сервере (п. 6.5).
            if (! Hash::check($password, $currentCaptain->password)) {
                throw new MembershipException(__('messages.wrong_password'));
            }

            if (! $team->activeMemberships()->where('user_id', $newCaptain->id)->exists()) {
                throw new MembershipException(__('messages.member_not_found'));
            }

            $team->captain_id = $newCaptain->id;
            $team->save();

            DB::afterCommit(function () use ($team, $newCaptain): void {
                // Новый капитан и все участники получают уведомление (п. 9.1).
                $newCaptain->notify(new \App\Notifications\CaptainshipTransferred($team));

                $team->activeMemberships()->with('user')->get()
                    ->each(fn (TeamMembership $m) => $m->user_id !== $newCaptain->id
                        ? $m->user?->notify(new \App\Notifications\CaptainshipTransferred($team, isNewCaptain: false))
                        : null);
            });
        });
    }

    /**
     * Расформирование команды: завершение членств с причиной
     * «Команда расформирована», отмена действующих регистраций
     * (по допустимым статусам раздела 8), аннулирование заявок,
     * отзыв приглашений.
     */
    public function dissolve(Team $team): void
    {
        $team->activeMemberships()->get()->each(fn (TeamMembership $m) => $m->forceFill([
            'left_at' => now(),
            'leave_reason' => MembershipLeaveReason::TeamDissolved,
        ])->save());

        // Регистрации отменяются только там, где это допустимо правилами раздела 8.
        $team->registrations()
            ->whereIn('status', [\App\Enums\RegistrationStatus::Confirmed->value, \App\Enums\RegistrationStatus::Waitlist->value])
            ->whereHas('event', fn ($q) => $q->whereIn('status', [
                \App\Enums\EventStatus::Draft->value,
                \App\Enums\EventStatus::RegistrationOpen->value,
                \App\Enums\EventStatus::RegistrationClosed->value,
            ]))
            ->update(['status' => \App\Enums\RegistrationStatus::CancelledByTeam->value]);

        \App\Models\TeamJoinRequest::query()
            ->where('team_id', $team->id)
            ->where('status', \App\Enums\TeamJoinRequestStatus::Pending->value)
            ->update([
                'status' => \App\Enums\TeamJoinRequestStatus::Annulled->value,
                'decided_at' => now(),
            ]);

        \App\Models\TeamInvite::query()
            ->where('team_id', $team->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $team->forceFill(['is_dissolved' => true])->save();
    }

    /** Активное членство конкретного пользователя в команде. */
    private function activeMembership(Team $team, User $user): TeamMembership
    {
        $membership = $team->activeMemberships()->where('user_id', $user->id)->first();

        if ($membership === null) {
            throw new MembershipException(__('messages.not_a_member'));
        }

        return $membership;
    }
}
