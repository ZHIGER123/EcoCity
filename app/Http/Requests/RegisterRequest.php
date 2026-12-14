<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAccount;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use ValidatesAccount;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Email — в нижний регистр без пробелов; телефон нормализуется до проверки уникальности.
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => Phone::normalize($this->input('phone')) ?? $this->input('phone'),
            'name' => trim((string) $this->input('name')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => self::nameRules(),
            'email' => self::emailRules(),
            'phone' => array_merge(self::phoneRules(), ['unique:users,phone']),
            'password' => ['required', 'string', 'min:8', 'regex:/[[:alpha:]]/', 'regex:/\d/'],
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
