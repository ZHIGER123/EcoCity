<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    /** Редактировать название и описание может только капитан своей команды (п. 6.3). */
    public function update(User $user, Team $team): bool
    {
        return $team->captain_id === $user->id && ! $team->is_dissolved;
    }

    /** Создание команды: пользователь без команды (проверка сервиса) и не админ-привилегия. */
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    /** Капитанские действия над командой: заявки, приглашения, исключение, передача капитанства. */
    public function manage(User $user, Team $team): bool
    {
        return $team->captain_id === $user->id && ! $team->is_dissolved;
    }
}
