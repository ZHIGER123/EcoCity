<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAccount;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    use ValidatesAccount;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => Phone::normalize($this->input('phone')) ?? $this->input('phone'),
            'name' => trim((string) $this->input('name')),
        ]);
    }

    /** Уникальность — без учёта собственной записи (п. 5.3). */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => self::nameRules(),
            'email' => array_merge(self::emailRules(), [Rule::unique('users', 'email')->ignore($userId)]),
            'phone' => array_merge(self::phoneRules(), [Rule::unique('users', 'phone')->ignore($userId)]),
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => __('messages.email_taken'),
            'phone.unique' => __('validation.phone_unique'),
        ];
    }
}
