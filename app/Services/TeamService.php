<?php

namespace App\Services;

use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Создание и обновление команд (п. 6.3).
 * Создатель автоматически становится капитаном и участником.
 * Пользователь, уже состоящий в команде, создать новую команду не может —
 * это дополнительно защищено уникальным индексом активного членства (п. 11.1).
 */
class TeamService
{
    /**
     * Создание команды: создатель становится капитаном и участником.
     * Бросает AlreadyInTeamException, если пользователь уже в команде.
     */
    public function create(User $creator, string $name, ?string $description): Team
    {
        return DB::transaction(function () use ($creator, $name, $description): Team {
            // Блокируем строку пользователя: две параллельные попытки
            // создания не должны обойти проверку активного членства.
            $creator = User::query()->whereKey($creator->id)->lockForUpdate()->firstOrFail();

            if ($creator->activeMembership()->exists()) {
                throw new AlreadyInTeamException(__('messages.already_in_team', [
                    'team' => $creator->activeTeam->name ?? '',
                ]));
            }

            $team = Team::create([
                'name' => $name,
                'description' => $description !== null && $description !== '' ? $description : null,
                'captain_id' => $creator->id,
            ]);

            TeamMembership::create([
                'user_id' => $creator->id,
                'team_id' => $team->id,
                'joined_at' => now(),
            ]);

            return $team;
        });
    }

    /** Редактирование названия и описания капитаном (п. 6.3). */
    public function update(Team $team, string $name, ?string $description): Team
    {
        $team->name = $name;
        $team->description = $description !== null && $description !== '' ? $description : null;
        $team->save();

        return $team;
    }
}
