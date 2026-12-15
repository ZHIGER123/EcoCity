<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Кэш блока «EcoCity в цифрах» (п. 4): единый ключ для модуля A
 * (чтение/запись) и модулей E (сброс при отметках присутствия, п. 8.6)
 * и D (сброс при смене статуса мероприятия).
 */
class StatsCache
{
    public const KEY = 'ecocity.stats';

    public static function flush(): void
    {
        Cache::forget(self::KEY);
    }
}
