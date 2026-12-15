<?php

namespace App\Support;

/**
 * Утилиты SEO (п. 3.3): авто-описание страницы мероприятия
 * из текста — без HTML, до 160 символов, обрезка по границе слова
 * с добавлением «…».
 */
final class Seo
{
    public const DESCRIPTION_MAX = 160;

    public static function descriptionFrom(string $html): string
    {
        $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));

        // Нормализация пробелов после снятия тегов.
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        if (mb_strlen($text) <= self::DESCRIPTION_MAX) {
            return $text;
        }

        $cut = mb_substr($text, 0, self::DESCRIPTION_MAX);

        // Обрезка по границе слова: последний пробел не ближе 2/3 лимита.
        $space = mb_strrpos($cut, ' ');
        $cut = $space !== false && $space >= (int) (self::DESCRIPTION_MAX * 2 / 3)
            ? mb_substr($cut, 0, $space)
            : $cut;

        return $cut.'…';
    }

    public const EXCERPT_MAX = 200;

    /**
     * Краткое описание в карточке мероприятия (п. 4.3): без HTML,
     * не более 200 символов, обрезка по границе слова с «…».
     */
    public static function cardExcerpt(string $html): string
    {
        $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        if (mb_strlen($text) <= self::EXCERPT_MAX) {
            return $text;
        }

        $cut = mb_substr($text, 0, self::EXCERPT_MAX);
        $space = mb_strrpos($cut, ' ');
        $cut = $space !== false && $space >= (int) (self::EXCERPT_MAX * 2 / 3)
            ? mb_substr($cut, 0, $space)
            : $cut;

        return $cut.'…';
    }
}
