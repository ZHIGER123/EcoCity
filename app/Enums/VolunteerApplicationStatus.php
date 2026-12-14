<?php

namespace App\Enums;

enum VolunteerApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /** Значения enum для in_array-проверок в контроллерах. */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'На рассмотрении',
            self::Approved => 'Одобрена',
            self::Rejected => 'Отклонена',
        };
    }

    public function isPending(): bool
    {
        return $this === self::Pending;
    }
}
