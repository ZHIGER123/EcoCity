<?php

namespace App\Http\Requests;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Редактирование названия и описания капитаном своей команды (п. 6.3).
 * Название — то же правило уникальности, что и при создании: без учёта
 * регистра и после схлопывания пробелов, только среди нерасформированных.
 */
class UpdateTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Право проверяется в контроллере через TeamPolicy::update.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name'));

        $this->merge([
            'name' => preg_replace('/\s+/u', ' ', $name),
        ]);
    }

    public function rules(): array
    {
        /** @var Team $team */
        $team = $this->route('team');

        return [
            'name' => ['required', 'string', 'min:3', 'max:50', Rule::unique('teams', 'name')
                ->where(fn ($q) => $q->where('is_dissolved', false))
                ->ignore($team->id)],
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
