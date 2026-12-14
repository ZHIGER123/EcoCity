<?php

namespace App\Enums;

enum VolunteerParticipationFormat: string
{
    case Individual = 'individual';
    case Team = 'team';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Индивидуальное участие',
            self::Team => 'Участие в составе команды',
        };
    }
}
