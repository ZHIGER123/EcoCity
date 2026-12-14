<?php

namespace App\Http\Requests\Concerns;

use App\Support\Phone;

/**
 * Общие правила валидации учётных данных (п. 2.3 задания):
 * правила регистрации, общие для /register и /volunteer,
 * вынесены сюда и не дублируются в Form Request.
 */
trait ValidatesAccount
{
    /** Имя: 2–100 символов, буквы, пробел и дефис, минимум два слова. */
    public static function nameRules(): array
    {
        return [
            'required',
            'string',
            'min:2',
            'max:100',
            'regex:/^[\p{L}\s-]+$/u',
            function ($attribute, $value, $fail) {
                // Минимум два слова (имя и фамилия).
                if (count(preg_split('/\s+/', trim($value), -1, PREG_SPLIT_NO_EMPTY)) < 2) {
                    $fail(__('validation.name_two_words'));
                }
            },
        ];
    }

    /** Email: корректный адрес, уникальный без учёта регистра (сообщение — Приложение Б). */
    public static function emailRules(): array
    {
        return ['required', 'string', 'email:filter', 'max:255', 'unique:users,email'];
    }

    /** Телефон: распознаваемый формат, уникальный после нормализации. */
    public static function phoneRules(): array
    {
        return [
            'required',
            'string',
            function ($attribute, $value, $fail) {
                if (Phone::normalize($value) === null) {
                    $fail(__('validation.phone_format'));
                }
            },
        ];
    }
}
