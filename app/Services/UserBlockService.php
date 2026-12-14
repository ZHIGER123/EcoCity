<?php

namespace App\Services;

use App\Enums\MembershipLeaveReason;
use App\Enums\RegistrationStatus;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Блокировка пользователей (п. 5.5).
 * Нельзя блокировать администратора; членство завершается по правилам
 * раздела 6.5: капитан с участниками — не блокируется до передачи
 * капитанства, единственный участник — команда расформировывается.
 */
class UserBlockService
{
    /**
     * Бросает UserBlockedException с сообщением-причиной, если блокировка запрещена.
     * Завершает активное членство, при необходимости расформировывает команду,
     * аннулирует заявки на вступление и отзывает приглашения.
     */
    public function block(User $target, string $reason): void
    {
        DB::transaction(function () use ($target, $reason): void {
            $target = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($target->isAdmin()) {
                throw new UserBlockedException(__('messages.block_admin_forbidden'));
            }

            if ($target->is_blocked) {
                return;
            }

            $membership = $target->memberships()->active()->first();

            if ($membership !== null) {
                $team = $membership->team()->lockForUpdate()->firstOrFail();

                if ($team->captain_id === $target->id) {
                    $otherMembers = $team->activeMemberships()
                        ->where('user_id', '!=', $target->id)
                        ->count();

                    if ($otherMembers > 0) {
                        // Капитан с участниками не блокируется до передачи капитанства (п. 5.5).
                        throw new UserBlockedException(__('messages.block_captain_with_members'));
                    }

                    // Единственный участник — команда расформировывается (п. 5.5, п. 6.5).
                    $this->dissolveTeam($team, $target);
                } else {
                    // Исключение из команды по правилам выхода (п. 6.5).
                    $membership->forceFill([
                        'left_at' => now(),
                        'leave_reason' => MembershipLeaveReason::Blocked,
                    ])->save();
                }
            }

            // Заявки на вступление в статусе «На рассмотрении» — аннулированы.
            TeamJoinRequest::query()
                ->where('user_id', $target->id)
                ->where('status', \App\Enums\TeamJoinRequestStatus::Pending->value)
                ->update(['status' => \App\Enums\TeamJoinRequestStatus::Annulled->value]);

            $target->forceFill([
                'is_blocked' => true,
                'block_reason' => $reason,
            ])->save();

            // Активная сессия заблокированного пользователя завершается (п. 5.2).
            DB::table('sessions')->where('user_id', $target->id)->delete();
        });
    }

    public function unblock(User $target): void
    {
        $target->forceFill([
            'is_blocked' => false,
            'block_reason' => null,
        ])->save();
    }

    /**
     * Расформирование команды: снятие капитанства, завершение членств,
     * отмена действующих регистраций, аннулирование заявок, отзыв приглашений.
     * Отмена регистраций — по допустимым статусам раздела 8.
     */
    private function dissolveTeam(Team $team, User $captain): void
    {
        $team->activeMemberships()
            ->get()
            ->each(fn ($m) => $m->forceFill([
                'left_at' => now(),
                'leave_reason' => MembershipLeaveReason::TeamDissolved,
            ])->save());

        // Регистрации, которые ещё можно отменить (не в завершённой/отменённой истории).
        $team->registrations()
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
            ->whereHas('event', fn ($q) => $q->whereIn('status', [\App\Enums\EventStatus::Draft->value, \App\Enums\EventStatus::RegistrationOpen->value, \App\Enums\EventStatus::RegistrationClosed->value]))
            ->update(['status' => RegistrationStatus::CancelledByTeam->value]);

        TeamJoinRequest::query()
            ->where('team_id', $team->id)
            ->where('status', \App\Enums\TeamJoinRequestStatus::Pending->value)
            ->update(['status' => \App\Enums\TeamJoinRequestStatus::Annulled->value]);

        TeamInvite::query()
            ->where('team_id', $team->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        // captain_id остаётся заполненным (столбец NOT NULL): у расформированной
        // команды сохраняется последний капитан, признак is_dissolved — главная метка.
        $team->forceFill(['is_dissolved' => true])->save();
    }
}
