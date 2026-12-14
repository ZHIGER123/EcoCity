<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlist = 'waitlist';
    case CancelledByTeam = 'cancelled_by_team';
    case ExcludedByAdmin = 'excluded_by_admin';
    case CancelledByEvent = 'cancelled_by_event';
    case WaitlistExpired = 'waitlist_expired';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Подтверждена',
            self::Waitlist => 'В листе ожидания',
            self::CancelledByTeam => 'Отменена командой',
            self::ExcludedByAdmin => 'Исключена администратором',
            self::CancelledByEvent => 'Отменена в связи с отменой мероприятия',
            self::WaitlistExpired => 'Не подтверждена (лист ожидания истёк)',
        };
    }

    /** Действующая регистрация: занимает места или стоит в листе ожидания (п. 8.1). */
    public function isActive(): bool
    {
        return in_array($this, [self::Confirmed, self::Waitlist], true);
    }

    /** Подтверждённая регистрация занимает места (команды в листе ожидания — нет, п. 8.2). */
    public function occupiesPlaces(): bool
    {
        return $this === self::Confirmed;
    }
}
