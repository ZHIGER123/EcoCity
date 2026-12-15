<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Смена статуса мероприятия (п. 7.5). Целевой статус ограничен
 * таблицей допустимых переходов — форма предлагает только разрешённые,
 * но серверные проверки EventStatusService остаются единственной защитой.
 */
class ChangeEventStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(EventStatus::class)],
            // Причина отмены обязательна для перехода в «Отменено» (п. 7.1) —
            // требование проверяет EventStatusService: проверка перехода
            // должна выигрывать у проверки формы, как того требует Приложение Б.
            'cancel_reason' => ['nullable', 'string', 'min:10', 'max:1000'],
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'cancel_reason.min' => __('validation.reason_min', ['min' => 10]),
        ];
    }
}
