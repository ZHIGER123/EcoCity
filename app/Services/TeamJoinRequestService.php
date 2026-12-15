<?php

namespace App\Services;

use App\Enums\TeamJoinRequestStatus;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use App\Notifications\JoinRequestAnnulled;
use App\Notifications\JoinRequestApproved;
use App\Notifications\JoinRequestCreated;
use App\Notifications\JoinRequestRejected;
use Illuminate\Support\Facades\DB;

/**
 * Заявки на вступление в команду (п. 6.4).
 * Правила:
 *  - лимит max_team_size проверяется при подаче и повторно при одобрении;
 *  - повторная заявка после отклонения — через reapply_cooldown_hours;
 *  - параллельные заявки в несколько команд разрешены;
 *  - при вступлении остальные заявки пользователя — «Аннулирована».
 */
class TeamJoinRequestService
{
    /**
     * Подача заявки. Бросает JoinRequestException с сообщением-причиной.
     */
    public function submit(User $user, Team $team): TeamJoinRequest
    {
        return DB::transaction(function () use ($user, $team): TeamJoinRequest {
            // Блокируем строку команды против параллельной подачи в заполненную команду.
            $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($team->is_dissolved) {
                throw new JoinRequestException(__('messages.invalid_invite'));
            }

            if ($user->activeMembership()->exists()) {
                throw new JoinRequestException(__('messages.already_in_team', [
                    'team' => $user->activeTeam?->name ?? '',
                ]));
            }

            // Заявка в команду, где уже max_team_size участников, не принимается (п. 6.4).
            $membersCount = $team->activeMemberships()->count();

            if ($membersCount >= (int) config('ecocity.max_team_size')) {
                throw new JoinRequestException(__('messages.team_full', [
                    'team' => $team->name,
                    'max' => (int) config('ecocity.max_team_size'),
                ]));
            }

            // Заявка на рассмотрении в ту же команду — повторная не допускается.
            $pending = $team->joinRequests()
                ->where('user_id', $user->id)
                ->where('status', TeamJoinRequestStatus::Pending->value)
                ->exists();

            if ($pending) {
                throw new JoinRequestException(__('messages.join_request_pending_exists', [
                    'team' => $team->name,
                ]));
            }

            // Повторная заявка после отклонения — только через reapply_cooldown_hours.
            $lastRejected = $team->joinRequests()
                ->where('user_id', $user->id)
                ->where('status', TeamJoinRequestStatus::Rejected->value)
                ->orderByDesc('decided_at')
                ->first();

            if ($lastRejected !== null) {
                $cooldownHours = (int) config('ecocity.reapply_cooldown_hours');
                $allowedAt = $lastRejected->decided_at->addHours($cooldownHours);

                if (now()->lessThan($allowedAt)) {
                    throw new JoinRequestException(__('messages.reapply_after', [
                        'team' => $team->name,
                        // Отображение в ДД.ММ.ГГГГ ЧЧ:ММ (п. 3 задания).
                        'datetime' => $allowedAt->timezone(config('app.display_timezone', 'Asia/Almaty'))->format('d.m.Y H:i'),
                    ]));
                }
            }

            $joinRequest = TeamJoinRequest::create([
                'user_id' => $user->id,
                'team_id' => $team->id,
                'status' => TeamJoinRequestStatus::Pending->value,
            ]);

            // Капитан получает уведомление после фиксации транзакции (п. 9.1).
            $captain = $team->captain()->first();
            if ($captain !== null) {
                DB::afterCommit(fn () => $captain->notify(
                    new JoinRequestCreated($user, $team),
                ));
            }

            return $joinRequest;
        });
    }

    /**
     * Одобрение заявки капитаном. Лимит max_team_size проверяется повторно;
     * при нарушении — откат всей транзакции (п. 6.4, тест 12.1 №12-подобные).
     * Все остальные заявки пользователя — «Аннулирована» (п. 6.4).
     */
    public function approve(TeamJoinRequest $joinRequest, User $captain): void
    {
        DB::transaction(function () use ($joinRequest): void {
            // Атомарная защита от двойной обработки (в том числе двумя капитанами).
            $joinRequest = TeamJoinRequest::query()
                ->whereKey($joinRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($joinRequest->status !== TeamJoinRequestStatus::Pending) {
                throw new JoinRequestException(__('messages.join_request_pending_exists', [
                    'team' => $joinRequest->team?->name ?? '',
                ]));
            }

            $team = Team::query()->whereKey($joinRequest->team_id)->lockForUpdate()->firstOrFail();

            $user = User::query()->whereKey($joinRequest->user_id)->lockForUpdate()->firstOrFail();

            if ($user->activeMembership()->exists()) {
                throw new JoinRequestException(__('messages.already_in_team', [
                    'team' => $user->activeTeam?->name ?? '',
                ]));
            }

            // Повторная проверка лимита при одобрении (п. 6.4).
            $membersCount = $team->activeMemberships()->count();

            if ($membersCount >= (int) config('ecocity.max_team_size')) {
                throw new JoinRequestException(__('messages.team_full', [
                    'team' => $team->name,
                    'max' => (int) config('ecocity.max_team_size'),
                ]));
            }

            $joinRequest->forceFill([
                'status' => TeamJoinRequestStatus::Approved->value,
                'decided_at' => now(),
            ])->save();

            TeamMembership::create([
                'user_id' => $user->id,
                'team_id' => $team->id,
                'joined_at' => now(),
            ]);

            // Проверки раздела 8.4 для действующих регистраций команды;
            // исключение откатывает всю транзакцию (тест 12.1 №12).
            app(RosterChangeService::class)->afterMemberJoined($team, $user);

            // Все остальные заявки на рассмотрении пользователя — «Аннулирована» (п. 6.4);
            // авторы каждой аннулированной заявки получают уведомление (п. 9.1).
            $annulled = TeamJoinRequest::query()
                ->where('user_id', $user->id)
                ->where('id', '!=', $joinRequest->id)
                ->where('status', TeamJoinRequestStatus::Pending->value)
                ->get(['id', 'team_id']);

            TeamJoinRequest::query()
                ->whereIn('id', $annulled->pluck('id'))
                ->update(['status' => TeamJoinRequestStatus::Annulled->value, 'decided_at' => now()]);

            // Уведомления — после фиксации транзакции (п. 9.1).
            DB::afterCommit(fn () => $user->notify(
                new JoinRequestApproved($team),
            ));

            DB::afterCommit(function () use ($annulled): void {
                $annulled->each(function (TeamJoinRequest $annulledRequest): void {
                    $author = User::query()->find($annulledRequest->user_id);
                    $otherTeam = Team::query()->find($annulledRequest->team_id);

                    $author?->notify(new JoinRequestAnnulled($otherTeam));
                });
            });
        });
    }

    /**
     * Отклонение заявки капитаном (с необязательным комментарием).
     */
    public function reject(TeamJoinRequest $joinRequest, ?string $comment): void
    {
        DB::transaction(function () use ($joinRequest, $comment): void {
            $joinRequest = TeamJoinRequest::query()
                ->whereKey($joinRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($joinRequest->status !== TeamJoinRequestStatus::Pending) {
                throw new JoinRequestException(__('messages.join_request_pending_exists', [
                    'team' => $joinRequest->team?->name ?? '',
                ]));
            }

            $joinRequest->forceFill([
                'status' => TeamJoinRequestStatus::Rejected->value,
                'decided_at' => now(),
                'decision_comment' => $comment !== null && $comment !== '' ? $comment : null,
            ])->save();

            $applicant = User::query()->whereKey($joinRequest->user_id)->first();

            DB::afterCommit(fn () => $applicant?->notify(
                new JoinRequestRejected($joinRequest->team, $comment),
            ));
        });
    }

    /**
     * Отзыв собственной заявки, пока она на рассмотрении (п. 6.4).
     */
    public function withdraw(TeamJoinRequest $joinRequest, User $user): void
    {
        DB::transaction(function () use ($joinRequest, $user): void {
            $joinRequest = TeamJoinRequest::query()
                ->whereKey($joinRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($joinRequest->user_id !== $user->id) {
                // Попытка отозвать чужую заявку — 404 (п. 3.5).
                abort(404);
            }

            if ($joinRequest->status !== TeamJoinRequestStatus::Pending) {
                throw new JoinRequestException(__('messages.join_request_pending_exists', [
                    'team' => $joinRequest->team?->name ?? '',
                ]));
            }

            $joinRequest->forceFill([
                'status' => TeamJoinRequestStatus::Withdrawn->value,
                'decided_at' => now(),
            ])->save();
        });
    }
}
