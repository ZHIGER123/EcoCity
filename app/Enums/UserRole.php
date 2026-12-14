<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Volunteer = 'volunteer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Администратор',
            self::Volunteer => 'Волонтёр',
        };
    }
}
