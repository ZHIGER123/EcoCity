<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesEventData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Редактирование мероприятия (п. 7.6): ограничения по статусам
 * и оптимистическая блокировка реализуются в EventAdminService,
 * форма всегда передаёт версию записи.
 */
class UpdateEventRequest extends FormRequest
{
    use ValidatesEventData;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            ...$this->eventDataRules(),
            // Оптимистическая блокировка: версия из формы (п. 7.6).
            'version' => ['required', 'integer', 'min:1'],
            // Флажок «Удалить изображение» (п. 7.2).
            'remove_image' => ['nullable', 'boolean'],
        ];
    }
}
