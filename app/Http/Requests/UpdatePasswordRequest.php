<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Текущий пароль обязателен; новый — минимум 8 символов, буква и цифра.
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/[[:alpha:]]/', 'regex:/\d/'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.current_password' => __('validation.current_password_incorrect'),
        ];
    }
}
