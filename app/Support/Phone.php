<?php

namespace App\Support;

/**
 * Нормализация телефонных номеров (п. 5.1 задания).
 * Принимаются форматы +7 (701) 123-45-67, 87011234567, 7 701 123 45 67,
 * +77011234567 — сохраняются и сравниваются как +77011234567.
 */
final class Phone
{
    /** Нормализует ввод к виду +7XXXXXXXXXX или null, если номер не распознан. */
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $input) ?? '';

        // 8 701 123 45 67 → 7 701 123 45 67; 701 123 45 67 (без кода) → код добавляется.
        if (strlen($digits) === 11 && $digits[0] === '8') {
            $digits = '7'.substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            $digits = '7'.$digits;
        }

        if (strlen($digits) !== 11 || $digits[0] !== '7') {
            return null;
        }

        return '+'.$digits;
    }

    /** Формат отображения +7 (701) 123-45-67. */
    public static function format(?string $normalized): string
    {
        if ($normalized === null || strlen($normalized) !== 12) {
            return (string) $normalized;
        }

        $d = substr($normalized, 2); // 10 цифр после +7

        return sprintf('+7 (%s) %s-%s-%s', substr($d, 0, 3), substr($d, 3, 3), substr($d, 6, 2), substr($d, 8, 2));
    }

    /**
     * Цифровой отпечаток для поиска: ввод в любом формате сводится к подстроке
     * нормализованного номера. «701 123-45-67» → «7011234567»,
     * «87011234567» → «77011234567».
     */
    public static function searchKey(?string $input): string
    {
        $digits = preg_replace('/\D/', '', (string) $input) ?? '';

        if (strlen($digits) === 11 && $digits[0] === '8') {
            $digits = '7'.substr($digits, 1);
        }

        return $digits;
    }
}
