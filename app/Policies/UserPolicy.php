<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** Список пользователей — только администратор (п. 5.5). */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Блокировка — только администратор (п. 5.5). */
    public function block(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Разблокировка — только администратор (п. 5.5). */
    public function unblock(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Панель заявок волонтёров, экспорт и аудит — только администратор (п. 5.4, 9.2). */
    public function administer(User $user): bool
    {
        return $user->isAdmin();
    }
}
