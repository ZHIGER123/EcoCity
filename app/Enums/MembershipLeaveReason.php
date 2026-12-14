<?php

namespace App\Enums;

/** Причины окончания членства (п. 6.5). Запись истории не удаляется. */
enum MembershipLeaveReason: string
{
    case Voluntary = 'voluntary';
    case RemovedByCaptain = 'removed_by_captain';
    case RemovedByAdmin = 'removed_by_admin';
    case Blocked = 'blocked';
    case TeamDissolved = 'team_dissolved';

    public function label(): string
    {
        return match ($this) {
            self::Voluntary => 'Вышел сам',
            self::RemovedByCaptain => 'Исключён капитаном',
            self::RemovedByAdmin => 'Исключён администратором',
            self::Blocked => 'Заблокирован',
            self::TeamDissolved => 'Команда расформирована',
        };
    }
}
