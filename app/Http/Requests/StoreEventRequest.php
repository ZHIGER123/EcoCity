<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesEventData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Создание мероприятия (п. 7.6). Новое мероприятие всегда
 * создаётся в статусе «Черновик» (п. 7.1) — статус в форме не вводится.
 */
class StoreEventRequest extends FormRequest
{
    use ValidatesEventData;

    public function authorize(): bool
    {
        // Создание и редактирование — только администратор (п. 7.6);
        // запрет гостям и волонтёрам формулирует политика Event.
        return true;
    }

    public function rules(): array
    {
        return $this->eventDataRules();
    }
}
