<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAccount;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Заявка волонтёра (форма /volunteer, п. 4.4).
 * Правила имени, email и телефона — общие с /register (ValidatesAccount),
 * без дублирования (п. 2.3).
 */
class StoreVolunteerApplicationRequest extends FormRequest
{
    use ValidatesAccount;

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    public function rules(): array
    {
        return [
            'name' => self::nameRules(),
            // Email: уникальность проверяется в сервисе — существующий адрес
            // даёт сообщение со ссылкой на вход, а не ошибку формы (п. 4.4).
            'email' => ['required', 'string', 'email:filter', 'max:255'],
            'phone' => self::phoneRules(),
            'participation_format' => ['required', 'in:individual,team'],
            // Обязательное только при командном формате (п. 4.4).
            'team_name' => ['nullable', 'required_if:participation_format,team', 'string', 'max:50'],
            'activity_direction_id' => ['required', 'integer', 'exists:activity_directions,id'],
            // Минимум один вариант удобного времени (п. 4.4).
            'available_time' => ['required', 'array', 'min:1'],
            'available_time.*' => ['string', 'in:weekday_morning,weekday_evening,weekend'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'consent.accepted' => __('validation.consent_required'),
            'available_time.required' => __('validation.available_time_min'),
            'available_time.min' => __('validation.available_time_min'),
        ];
    }

    /**
     * Подготовка данных: email в нижний регистр без пробелов,
     * телефон нормализуется, при индивидуальном формате название
     * команды игнорируется и не сохраняется (п. 4.4).
     *
     * @return array<string, mixed>
     */
    public function validatedPayload(): array
    {
        $format = $this->string('participation_format')->toString();

        return [
            'name' => trim($this->string('name')->toString()),
            'email' => mb_strtolower(trim($this->string('email')->toString())),
            'phone' => Phone::normalize($this->string('phone')->toString()),
            'participation_format' => $format,
            'team_name' => $format === 'team' ? trim($this->string('team_name')->toString()) : null,
            'activity_direction_id' => (int) $this->integer('activity_direction_id'),
            'available_time' => array_values((array) $this->input('available_time', [])),
            'comment' => $this->string('comment')->toString() !== ''
                ? trim($this->string('comment')->toString())
                : null,
        ];
    }
}
