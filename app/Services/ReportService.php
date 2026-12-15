<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\ActivityDirection;
use App\Models\Event;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Отчёты (п. 10, модуль G): только администратор.
 *
 * Сводный отчёт и топ волонтёров строятся агрегирующими GROUP BY-запросами —
 * строки в память PHP не загружаются. Отчёт по отдельному мероприятию —
 * детальная выборка с жадной загрузкой (без N+1).
 */
class ReportService
{
    /**
     * Сводный отчёт по направлениям за период «с — по» по дате проведения.
     * Возвращаются все направления, даже без мероприятий в периоде.
     *
     * @return Collection<int, object>
     */
    public function summaryByDirection(?string $from, ?string $to): Collection
    {
        $statusCounts = $this->eventCountsByStatus($from, $to);
        $unique = $this->uniqueTeamsAndParticipants($from, $to);
        $fill = $this->averageFillByDirection($from, $to);
        $attendance = $this->attendanceByDirection($from, $to);

        return ActivityDirection::query()
            ->orderBy('name')
            ->get()
            ->map(fn (ActivityDirection $direction): object => (object) [
                'direction' => $direction,
                'events_by_status' => $statusCounts[$direction->id] ?? [],
                'events_total' => array_sum($statusCounts[$direction->id] ?? []),
                'unique_teams' => $unique[$direction->id]->teams ?? 0,
                'unique_participants' => $unique[$direction->id]->participants ?? 0,
                // null — в направлении нет опубликованных мероприятий с лимитом.
                'avg_fill_percent' => $fill[$direction->id] ?? null,
                'attendance_marks_total' => $attendance[$direction->id]->total ?? 0,
                'attendance_present' => $attendance[$direction->id]->present ?? 0,
                'attendance_percent' => isset($attendance[$direction->id])
                    && $attendance[$direction->id]->total > 0
                    ? round(100 * $attendance[$direction->id]->present / $attendance[$direction->id]->total, 1)
                    : null,
            ]);
    }

    /**
     * Топ волонтёров по количеству посещённых (отмеченных присутствующими)
     * мероприятий за период (п. 10). Один агрегирующий запрос.
     */
    public function topVolunteers(?string $from, ?string $to, int $limit): Collection
    {
        return DB::table('attendance_marks as am')
            ->join('registration_participants as rp', 'rp.id', '=', 'am.registration_participant_id')
            ->join('event_registrations as er', function ($join): void {
                $join->on('er.id', '=', 'rp.registration_id')
                    ->where('er.status', RegistrationStatus::Confirmed->value);
            })
            ->join('events as e', function ($join): void {
                $join->on('e.id', '=', 'er.event_id')
                    ->where('e.status', EventStatus::Completed->value);
            })
            ->join('users as u', 'u.id', '=', 'rp.user_id')
            ->selectRaw('u.id, u.name, COUNT(*) AS attended_events')
            ->where('am.present', 1)
            ->where('u.role', UserRole::Volunteer->value)
            ->when($from !== null && $from !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('e.starts_at', '>=', $from.' 00:00:00'))
            ->when($to !== null && $to !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('e.starts_at', '<=', $to.' 23:59:59'))
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('attended_events')
            ->orderBy('u.name')
            ->limit($limit)
            ->get();
    }

    /**
     * Отчёт по мероприятию (п. 10): регистрации с командами, участники
     * из снимка, отметки присутствия и итоговые показатели.
     */
    public function eventReport(Event $event): object
    {
        $registrations = $event->registrations()
            ->with([
                'team:id,name',
                'participants:id,registration_id,user_id,joined_team_at',
                'participants.user:id,name,phone,email',
                'participants.attendanceMark:registration_participant_id,present',
            ])
            ->orderBy('id')
            ->get();

        // Итоги считаются по участникам снимка подтверждённых регистраций (п. 8.5, 8.6).
        $confirmed = $registrations->filter(
            fn ($registration): bool => $registration->status === RegistrationStatus::Confirmed,
        );

        $participants = $confirmed->flatMap(fn ($registration) => $registration->participants);
        $marks = $participants->map(fn ($participant) => $participant->attendanceMark)->filter();

        return (object) [
            'registrations' => $registrations,
            'snapshot_total' => $participants->count(),
            'present' => $marks->filter(fn ($mark): bool => $mark->present)->count(),
            'absent' => $marks->filter(fn ($mark): bool => ! $mark->present)->count(),
            'unmarked' => $participants->count() - $marks->count(),
            // Занятые места по людям = сумма размеров подтверждённых составов (п. 8.2).
            'fill_percent' => $event->max_participants > 0 && $participants->count() > 0
                ? round(100 * $participants->count() / $event->max_participants, 1)
                : null,
        ];
    }

    /** Мероприятия направления по статусам: {direction_id: {status: count}}. */
    private function eventCountsByStatus(?string $from, ?string $to): array
    {
        $rows = DB::table('events as e')
            ->selectRaw('e.activity_direction_id, e.status, COUNT(*) AS cnt')
            ->when($from !== null && $from !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('e.starts_at', '>=', $from.' 00:00:00'))
            ->when($to !== null && $to !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('e.starts_at', '<=', $to.' 23:59:59'))
            ->groupBy('e.activity_direction_id', 'e.status')
            ->get();

        $map = [];

        foreach ($rows as $row) {
            $map[$row->activity_direction_id][$row->status] = (int) $row->cnt;
        }

        return $map;
    }

    /**
     * Уникальные команды и уникальные участники подтверждённых
     * регистраций по направлениям: {direction_id: {teams, participants}}.
     */
    private function uniqueTeamsAndParticipants(?string $from, ?string $to): array
    {
        $rows = DB::table('events as e')
            ->join('event_registrations as er', function ($join): void {
                $join->on('er.event_id', '=', 'e.id')
                    ->where('er.status', RegistrationStatus::Confirmed->value);
            })
            ->leftJoin('registration_participants as rp', 'rp.registration_id', '=', 'er.id')
            ->selectRaw('e.activity_direction_id, COUNT(DISTINCT er.team_id) AS teams, COUNT(DISTINCT rp.user_id) AS participants')
            ->when($from !== null && $from !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('e.starts_at', '>=', $from.' 00:00:00'))
            ->when($to !== null && $to !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('e.starts_at', '<=', $to.' 23:59:59'))
            ->groupBy('e.activity_direction_id')
            ->get();

        return $rows->keyBy('activity_direction_id')
            ->map(fn ($row): object => (object) [
                'teams' => (int) $row->teams,
                'participants' => (int) $row->participants,
            ])
            ->all();
    }

    /**
     * Средняя заполняемость мероприятий по направлениям, %:
     * AVG(занятые места / лимит). Черновики и отменённые исключены —
     * они не проводились, их нулевая заполняемость искажает среднее.
     */
    private function averageFillByDirection(?string $from, ?string $to): array
    {
        $taken = DB::table('event_registrations')
            ->selectRaw('event_id, SUM(team_size) AS taken')
            ->where('status', RegistrationStatus::Confirmed->value)
            ->groupBy('event_id');

        $rows = DB::table('events as e')
            ->leftJoinSub($taken, 's', 's.event_id', '=', 'e.id')
            ->selectRaw('e.activity_direction_id, AVG(100 * COALESCE(s.taken, 0) / e.max_participants) AS avg_fill')
            ->whereNotIn('e.status', [EventStatus::Draft->value, EventStatus::Cancelled->value])
            ->where('e.max_participants', '>', 0)
            ->when($from !== null && $from !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('e.starts_at', '>=', $from.' 00:00:00'))
            ->when($to !== null && $to !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('e.starts_at', '<=', $to.' 23:59:59'))
            ->groupBy('e.activity_direction_id')
            ->get();

        return $rows
            ->filter(fn ($row): bool => $row->avg_fill !== null)
            ->mapWithKeys(fn ($row): array => [$row->activity_direction_id => round((float) $row->avg_fill, 1)])
            ->all();
    }

    /**
     * Процент присутствия на завершённых мероприятиях по направлениям:
     * {direction_id: {total, present}} — по отметкам присутствия (п. 8.6).
     */
    private function attendanceByDirection(?string $from, ?string $to): array
    {
        $rows = DB::table('events as e')
            ->join('event_registrations as er', function ($join): void {
                $join->on('er.event_id', '=', 'e.id')
                    ->where('er.status', RegistrationStatus::Confirmed->value);
            })
            ->join('registration_participants as rp', 'rp.registration_id', '=', 'er.id')
            ->join('attendance_marks as am', 'am.registration_participant_id', '=', 'rp.id')
            ->selectRaw('e.activity_direction_id, COUNT(*) AS total, SUM(CASE WHEN am.present = 1 THEN 1 ELSE 0 END) AS present')
            ->where('e.status', EventStatus::Completed->value)
            ->when($from !== null && $from !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('e.starts_at', '>=', $from.' 00:00:00'))
            ->when($to !== null && $to !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('e.starts_at', '<=', $to.' 23:59:59'))
            ->groupBy('e.activity_direction_id')
            ->get();

        return $rows->keyBy('activity_direction_id')
            ->map(fn ($row): object => (object) [
                'total' => (int) $row->total,
                'present' => (int) $row->present,
            ])
            ->all();
    }
}
