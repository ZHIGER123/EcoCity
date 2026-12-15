<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Действия капитана с регистрацией команды на мероприятие (п. 8.1):
 * полей формы нет — проверяется право (капитан команды) через Policy.
 */
class EventRegistrationActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route()->named('events.registrations.cancel')
            ? 'cancelRegistration'
            : 'register';

        return $this->user()->can($ability, [$this->route('event'), $this->route('registration')]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }
}
