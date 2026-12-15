<?php

namespace App\Services;

use App\Enums\TeamJoinRequestStatus;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use App\Notifications\JoinRequestAnnulled;
use Illuminate\Support\Facades\DB;

/**
 * Приглашения в команду (п. 6.6).
 * Токен — криптостойкая случайная строка ≥40 символов; в БД только SHA-256.
 * Счётчик использований увеличивается атомарно в транзакции: CHECK
 * used_count <= max_uses (п. 11.1) не даст превысить лимит при гонке.
 */
class TeamInviteService
{
    /**
     * Создание приглашения капитаном. Возвращает модель с незахешированным
     * токеном — полная ссылка показывается капитану только один раз (п. 6.6).
     */
    public function create(Team $team, User $captain): array
    {
        // 48 символов base64url — примерно 288 бит энтропии (≥40 требуется).
        $token = rtrim(strtr(base64_encode(random_bytes(36)), '+/', '-_'), '=');

        $invite = TeamInvite::create([
            'team_id' => $team->id,
            'token_hash' => hash('sha256', $token),
            'created_by' => $captain->id,
            'expires_at' => now()->addHours((int) config('ecocity.invite_ttl_hours')),
            'max_uses' => (int) config('ecocity.invite_max_uses'),
            'used_count' => 0,
        ]);

        return [$invite, $token];
    }

    /** Досрочный отзыв приглашения капитаном (п. 6.6). */
    public function revoke(TeamInvite $invite): void
    {
        if ($invite->revoked_at === null) {
            $invite->forceFill(['revoked_at' => now()])->save();
        }
    }

    /**
     * Вступление по приглашению авторизованным пользователем (POST, п. 6.6).
     * Атомарное увеличение счётчика в транзакции; невалидный/просроченный/
     * отозванный/исчерпанный токен даёт одно и то же сообщение и 404.
     */
    public function joinByToken(string $token, User $user): Team
    {
        return DB::transaction(function () use ($token, $user): Team {
            // Сначала захватываем слот счётчика — только потом входим в состав.
            $invite = TeamInvite::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if ($invite === null || ! $invite->status_valid) {
                // Одна и та же причина для всех случаев — без раскрытия деталей (п. 6.6).
                throw new InvalidInviteException(__('messages.invalid_invite'));
            }

            $team = Team::query()->whereKey($invite->team_id)->lockForUpdate()->firstOrFail();

            if ($team->is_dissolved) {
                throw new InvalidInviteException(__('messages.invalid_invite'));
            }

            if ($user->activeMembership()->exists()) {
                $current = $user->activeTeam;

                if ($current !== null && $current->id === $team->id) {
                    throw new InvalidInviteException(__('messages.already_in_team', ['team' => $team->name]));
                }

                throw new InvalidInviteException(__('messages.must_leave_current_team', ['team' => $team->name]));
            }

            // Лимит max_team_size проверяется при вступлении (п. 6.4, п. 8.4).
            $membersCount = $team->activeMemberships()->count();

            if ($membersCount >= (int) config('ecocity.max_team_size')) {
                throw new InvalidInviteException(__('messages.team_full', [
                    'team' => $team->name,
                    'max' => (int) config('ecocity.max_team_size'),
                ]));
            }

            // Атомарный счётчик: CHECK used_count <= max_uses откатит транзакцию при гонке.
            $updated = TeamInvite::query()
                ->whereKey($invite->id)
                ->whereColumn('used_count', '<', 'max_uses')
                ->update(['used_count' => DB::raw('used_count + 1')]);

            if ($updated !== 1) {
                throw new InvalidInviteException(__('messages.invalid_invite'));
            }

            TeamMembership::create([
                'user_id' => $user->id,
                'team_id' => $team->id,
                'joined_at' => now(),
            ]);

            // Проверки раздела 8.4 для действующих регистраций команды.
            app(RosterChangeService::class)->afterMemberJoined($team, $user);

            // Остальные заявки на рассмотрении пользователя — «Аннулирована» (п. 6.4);
            // авторы получают уведомление после фиксации (п. 9.1).
            $annulled = TeamJoinRequest::query()
                ->where('user_id', $user->id)
                ->where('status', TeamJoinRequestStatus::Pending->value)
                ->get(['id', 'team_id']);

            TeamJoinRequest::query()
                ->whereIn('id', $annulled->pluck('id'))
                ->update([
                    'status' => TeamJoinRequestStatus::Annulled->value,
                    'decided_at' => now(),
                ]);

            DB::afterCommit(function () use ($annulled): void {
                $annulled->each(function (TeamJoinRequest $annulledRequest): void {
                    $author = User::query()->find($annulledRequest->user_id);
                    $otherTeam = Team::query()->find($annulledRequest->team_id);

                    $author?->notify(new JoinRequestAnnulled($otherTeam));
                });
            });

            return $team;
        });
    }
}
