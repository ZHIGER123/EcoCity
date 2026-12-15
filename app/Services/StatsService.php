<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\AttendanceMark;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationParticipant;
use App\Models\Team;
use App\Models\User;
use App\Support\StatsCache;
use Illuminate\Support\Facades\Cache;

/**
 * Блок «EcoCity в цифрах» (п. 4): единый сервис и единый ключ кэша
 * для главной страницы и /about. Значения:
 *  - незаблокированные пользователи без администраторов;
 *  - активные (нерасформированные) команды;
 *  - завершённые мероприятия;
 *  - суммарные присутствовавшие (люди) на завершённых мероприятиях.
 */
class StatsService
{
    /**
     * @return array{volunteers: int, teams: int, completed_events: int, attendees: int}
     */
    public function get(): array
    {
        $values = Cache::remember(
            StatsCache::KEY,
            now()->addMinutes((int) config('ecocity.stats_cache_minutes')),
            fn (): array => $this->compute(),
        );

        return [
            'volunteers' => (int) ($values['volunteers'] ?? 0),
            'teams' => (int) ($values['teams'] ?? 0),
            'completed_events' => (int) ($values['completed_events'] ?? 0),
            'attendees' => (int) ($values['attendees'] ?? 0),
        ];
    }

    /** @return array{volunteers: int, teams: int, completed_events: int, attendees: int} */
    private function compute(): array
    {
        $attendees = (int) AttendanceMark::query()
            ->where('present', true)
            ->whereIn(
                'registration_participant_id',
                RegistrationParticipant::query()
                    ->select('id')
                    ->whereIn(
                        'registration_id',
                        EventRegistration::query()
                            ->select('id')
                            ->whereIn(
                                'event_id',
                                Event::query()->select('id')->where('status', EventStatus::Completed->value),
                            ),
                    ),
            )
            ->count();

        return [
            'volunteers' => User::query()
                ->where('role', '!=', UserRole::Admin->value)
                ->where('is_blocked', false)
                ->count(),
            'teams' => Team::query()->active()->count(),
            'completed_events' => Event::query()->where('status', EventStatus::Completed->value)->count(),
            'attendees' => $attendees,
        ];
    }
}
