<?php

namespace App\Http\Requests\Concerns;

use App\Rules\EventImage;
use Illuminate\Validation\Rule;

/**
 * Общие правила данных мероприятия (п. 7.1, п. 2.3 задания):
 * одни и те же проверки для создания и редактирования — без дублирования.
 */
trait ValidatesEventData
{
    /** @return array<string, mixed> */
    public function eventDataRules(): array
    {
        $minTeamSize = (int) config('ecocity.min_team_size');

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'activity_direction_id' => ['required', Rule::exists('activity_directions', 'id')],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => [
                'required', 'date', 'after:starts_at',
                // Длительность не более 12 часов (п. 7.1).
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $starts = strtotime((string) $this->input('starts_at'));
                    $ends = strtotime((string) $value);

                    if ($starts !== false && $ends !== false && ($ends - $starts) > 12 * 3600) {
                        $fail(__('validation.event_duration'));
                    }
                },
            ],
            'address' => ['required', 'string', 'max:255'],
            // Лимит участников: от min_team_size до 1000 (п. 7.1).
            'max_participants' => ['required', 'integer', 'min:'.$minTeamSize, 'max:1000'],
            'registration_starts_at' => ['required', 'date'],
            'registration_ends_at' => [
                'required', 'date',
                'after_or_equal:registration_starts_at',
                'before_or_equal:starts_at',
            ],
            'image' => ['nullable', 'file', 'max:2048', new EventImage],
        ];
    }
}
