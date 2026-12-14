<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Создание команды (п. 6.3). Название уникально 3–50 символов
 * без учёта регистра и после схлопывания пробелов — то же
 * правило, что и в генерируемом столбце unique_name_ci (п. 11.1);
 * на уровне БД уникальность защищена UNIQUE-индексом.
 */
class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Создание — привилегия любого авторизованного не-админа
        // без активной команды; запрет формулируется в контроллере.
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Схлопывание повторяющихся пробелов до валидации — так
        // «Зелёный патруль » и «Зелёный  патруль» дают одно значение.
        $name = trim((string) $this->input('name'));

        $this->merge([
            'name' => preg_replace('/\s+/u', ' ', $name),
        ]);
    }

    public function rules(): array
    {
        return [
            // Уникальность имени только среди нерасформированных команд (п. 6.3).
            'name' => ['required', 'string', 'min:3', 'max:50', Rule::unique('teams', 'name')
                ->where(fn ($q) => $q->where('is_dissolved', false))],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => __('messages.team_name_taken'),
        ];
    }
}
