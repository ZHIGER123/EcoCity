<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Формат отображения дат: ДД.ММ.ГГГГ ЧЧ:ММ в тайзоне Asia/Almaty
 * (хранение в UTC, п. 3 задания).
 */
final class Format
{
    public const FORMAT = 'd.m.Y H:i';

    public static function datetime(?CarbonInterface $value): ?string
    {
        return $value === null
            ? null
            : $value->timezone(config('app.display_timezone', 'Asia/Almaty'))->format(self::FORMAT);
    }
}
