<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum EventStatus: string
{
    case Draft = 'draft';
    case RegistrationOpen = 'registration_open';
    case RegistrationClosed = 'registration_closed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Черновик',
            self::RegistrationOpen => 'Регистрация открыта',
            self::RegistrationClosed => 'Регистрация закрыта',
            self::Completed => 'Завершено',
            self::Cancelled => 'Отменено',
        };
    }

    /**
     * Допустимые переходы (п. 7.5). Всё остальное блокируется на сервере
     * с сообщением Приложения Б «Переход из статуса "…" в статус "…" недопустим».
     */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::RegistrationOpen, self::Cancelled],
            self::RegistrationOpen => [self::Draft, self::RegistrationClosed, self::Cancelled],
            self::RegistrationClosed => [self::RegistrationOpen, self::Completed, self::Cancelled],
            // Из «Завершено» и «Отменено» переходов нет (п. 7.5).
            self::Completed, self::Cancelled => [],
        };
    }

    public function isDraft(): bool
    {
        return $this === self::Draft;
    }

    /**
     * Регистрация на мероприятие фактически открыта: статус «Регистрация открыта»
     * И текущее время внутри периода регистрации (п. 8.1). Проверка времени
     * дублируется при каждой операции — даже без запущенного планировщика.
     */
    public function acceptsRegistrations(CarbonInterface $now, CarbonInterface $registrationStartsAt, CarbonInterface $registrationEndsAt): bool
    {
        return $this === self::RegistrationOpen
            && $now->betweenIncluded($registrationStartsAt, $registrationEndsAt);
    }

    /** Регистрация закрыта (статусом), но состав ещё можно менять (не Завершено/Отменено). */
    public function allowsRosterChanges(): bool
    {
        return in_array($this, [self::Draft, self::RegistrationOpen, self::RegistrationClosed], true);
    }
}
