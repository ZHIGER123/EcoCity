<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\RegistrationParticipant;
use App\Models\User;
use App\Support\StatsCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Отметка присутствия (п. 8.6): для мероприятия в статусе «Завершено»
 * администратор отмечает каждого участника снимка одной формой;
 * правки — в течение 7 дней после окончания.
 */
class AttendanceService
{
    private const EDIT_WINDOW_DAYS = 7;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<int, int|string>  $presentParticipantIds  id участников снимка, отметленных присутствующими
     */
    public function mark(Event $event, array $presentParticipantIds, User $actor): void
    {
        if ($event->status !== EventStatus::Completed) {
            throw ValidationException::withMessages([
                'attendance' => __('messages.attendance_only_completed'),
            ]);
        }

        if ($event->ends_at->lessThan(now()->subDays(self::EDIT_WINDOW_DAYS))) {
            throw ValidationException::withMessages([
                'attendance' => __('messages.attendance_window_closed'),
            ]);
        }

        DB::transaction(function () use ($event, $presentParticipantIds, $actor): void {
            // Только участники снимка этого мероприятия (п. 8.6).
            $participants = RegistrationParticipant::query()
                ->whereIn('registration_id', $event->registrations()->select('id'))
                ->get();

            $presentIds = array_map(intval(...), $presentParticipantIds);

            foreach ($participants as $participant) {
                $present = in_array($participant->id, $presentIds, true);

                $participant->attendanceMark()->updateOrCreate(
                    ['registration_participant_id' => $participant->id],
                    ['present' => $present, 'marked_by' => $actor->id],
                );
            }

            $this->audit->log($actor, 'event_attendance_marked', 'event', $event->id, null, [
                'present' => count($presentIds),
                'total' => $participants->count(),
            ]);
        });

        // Сброс кэша статистики главной страницы — точка интеграции модуля A (п. 8.6).
        StatsCache::flush();
    }
}
