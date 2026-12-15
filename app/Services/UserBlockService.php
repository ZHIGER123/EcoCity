<?php

namespace App\Services;

use App\Enums\MembershipLeaveReason;
use App\Enums\TeamJoinRequestStatus;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Notifications\JoinRequestAnnulled;
use Illuminate\Support\Facades\DB;

/**
 * Блокировка пользователей (п. 5.5).
 * Нельзя блокировать администратора; членство завершается по правилам
 * раздела 6.5: капитан с участниками — не блокируется до передачи
 * капитанства, единственный участник — команда расформировывается.
 */
class UserBlockService
{
    public function __construct(
        private readonly TeamMembershipService $memberships,
        private readonly RosterChangeService $roster,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Бросает UserBlockedException с сообщением-причиной, если блокировка запрещена.
     * Завершает активное членство, при необходимости расформировывает команду,
     * аннулирует заявки на вступление и отзывает приглашения.
     */
    public function block(User $target, string $reason, User $actor): void
    {
        // Собранные внутри транзакции заявки; afterCommit выполняется после фиксации.
        $annulled = collect();

        DB::transaction(function () use ($target, $reason, $actor, &$annulled): void {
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
                    $this->memberships->dissolve($team);
                } else {
                    // Исключение из команды по правилам выхода (п. 6.5).
                    $membership->forceFill([
                        'left_at' => now(),
                        'leave_reason' => MembershipLeaveReason::Blocked,
                    ])->save();

                    // Блокировка — изменение состава (п. 8.4): проверки
                    // действующих регистраций команды.
                    $this->roster->afterMemberLeft($team, $target);
                }
            }

            // Заявки на вступление в статусе «На рассмотрении» — аннулированы;
            // авторы получают уведомление после фиксации (п. 9.1).
            $annulled = TeamJoinRequest::query()
                ->where('user_id', $target->id)
                ->where('status', TeamJoinRequestStatus::Pending->value)
                ->get(['id', 'team_id']);
            TeamJoinRequest::query()
                ->whereIn('id', $annulled->pluck('id'))
                ->update([
                    'status' => TeamJoinRequestStatus::Annulled->value,
                    'decided_at' => now(),
                ]);

            $target->forceFill([
                'is_blocked' => true,
                'block_reason' => $reason,
            ])->save();

            // Блокировка — действие администратора, пишется в журнал (п. 9.3).
            $this->audit->log(
                $actor,
                'user_blocked',
                'user',
                $target->id,
                ['is_blocked' => false],
                ['is_blocked' => true, 'block_reason' => $reason],
            );

            // Активная сессия заблокированного пользователя завершается (п. 5.2).
            DB::table('sessions')->where('user_id', $target->id)->delete();
        });

        // Авторы аннулированных заявок получают уведомление после фиксации (п. 9.1).
        DB::afterCommit(function () use ($annulled): void {
            $annulled->each(function (TeamJoinRequest $annulledRequest): void {
                $author = User::query()->find($annulledRequest->user_id);
                $otherTeam = Team::query()->find($annulledRequest->team_id);

                $author?->notify(new JoinRequestAnnulled($otherTeam));
            });
        });
    }

    public function unblock(User $target): void
    {
        $target->forceFill([
            'is_blocked' => false,
            'block_reason' => null,
        ])->save();
    }
}
