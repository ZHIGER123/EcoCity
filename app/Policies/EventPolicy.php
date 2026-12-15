<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    /** Черновик видит только администратор, остальные — 404 (п. 7.5). */
    public function view(?User $user, Event $event): bool
    {
        // Гость: черновик скрыт, остальные статусы открыты.
        if ($user === null) {
            return $event->status !== EventStatus::Draft;
        }

        return $event->status !== EventStatus::Draft || $user->isAdmin();
    }

    /** Создание и редактирование — только администратор (п. 7.6). */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /** Удаление разрешено только в статусе «Черновик» (п. 7.5). */
    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin() && $event->status === EventStatus::Draft;
    }

    /** Смена статуса — только администратор (п. 7.5). */
    public function changeStatus(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Отметка присутствия — только администратор (п. 8.6). */
    public function markAttendance(User $user): bool
    {
        return $user->isAdmin();
    }
}
