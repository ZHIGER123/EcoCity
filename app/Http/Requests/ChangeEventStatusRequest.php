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
            // Причина отмены обязательна при переводе в «Отменено» (п. 7.1);
            // требование «при статусе» проверяет правило below / сервис.
            'cancel_reason' => ['required_if:status,'.EventStatus::Cancelled->value, 'nullable', 'string', 'min:10', 'max:1000'],
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'cancel_reason.required_if' => __('validation.reason_min', ['min' => 10]),
        ];
    }
}
