<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\User;
use App\Notifications\EventCancelled;
use App\Notifications\TeamExcludedFromEvent;
use App\Notifications\WaitlistExpired;
use App\Support\StatsCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Жизненный цикл мероприятия (п. 7.5): допустимые переходы проверяются
 * на сервере (enum + условия времени), каждая смена пишет историю статусов,
 * журнал аудита и порождает уведомления.
 */
class EventStatusService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly WaitlistService $waitlist,
    ) {}

    /**
     * @throws ValidationException если переход недопустим или не выполнены
     *                             условия текущего статуса (Приложение Б).
     */
    public function changeStatus(
        Event $event,
        EventStatus $to,
        ?User $actor,
        ?string $comment = null,
        bool $isSystem = false,
        ?string $cancelReason = null,
    ): Event {
        $from = $event->status;

        // Любой переход вне таблицы допустимых блокируется на сервере,
        // даже если запрос отправлен в обход интерфейса (п. 7.5).
        if (! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => __('messages.invalid_status_transition', [
                    'from' => $from->label(),
                    'to' => $to->label(),
                ]),
            ]);
        }

        $this->assertConditions($event, $from, $to);

        // Причина отмены обязательна для статуса «Отменено» (п. 7.1)
        // и должна сохраниться в одном UPDATE вместе со статусом —
        // иначе CHECK-ограничение БД отклонит промежуточное состояние.
        if ($to === EventStatus::Cancelled) {
            if (trim((string) $cancelReason) === '' || mb_strlen(trim((string) $cancelReason)) < 10) {
                throw ValidationException::withMessages([
                    'cancel_reason' => __('validation.reason_min', ['min' => 10]),
                ]);
            }

            $cancelReason = trim((string) $cancelReason);
        }

        return DB::transaction(function () use ($event, $from, $to, $actor, $comment, $isSystem, $cancelReason): Event {
            $event->update([
                'status' => $to->value,
                // Смена статуса тоже меняет запись: версии редакторов
                // должны устареть, чтобы оптимистическая блокировка сработала.
                'version' => $event->version + 1,
                ...($cancelReason !== null ? ['cancel_reason' => $cancelReason] : []),
            ]);

            EventStatusHistory::create([
                'event_id' => $event->id,
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => $actor?->id,
                // Автоматические переходы планировщика — «Система» (п. 7.5).
                'is_system' => $isSystem,
                'comment' => $comment,
            ]);

            if ($to === EventStatus::Cancelled) {
                $this->cancelActiveRegistrations($event);
            }

            if ($to === EventStatus::RegistrationClosed) {
                $this->expireWaitlist($event);
            }

            $this->audit->log(
                $actor,
                'event_status_changed',
                'event',
                $event->id,
                ['status' => $from->value],
                ['status' => $to->value],
            );

            if ($to === EventStatus::Cancelled) {
                $this->notifyCancellation($event, (string) $event->cancel_reason);
            }

            // Статус входит в блок «EcoCity в цифрах» — кэш сбрасывается
            // в той же транзакции (п. 4).
            StatsCache::flush();

            return $event;
        });
    }

    /**
     * Исключение команды из мероприятия администратором (п. 7.4):
     * причина обязательна; места освобождаются, участники получают уведомление.
     * Обработка листа ожидания после освобождения мест — точка интеграции модуля E.
     */
    public function excludeRegistration(Event $event, EventRegistration $registration, string $reason, User $actor): void
    {
        DB::transaction(function () use ($event, $registration, $reason, $actor): void {
            $registration->update(['status' => RegistrationStatus::ExcludedByAdmin]);

            $this->audit->log(
                $actor,
                'event_registration_excluded',
                'event_registration',
                $registration->id,
                ['status' => $registration->getOriginal('status')],
                ['status' => RegistrationStatus::ExcludedByAdmin->value, 'reason' => $reason],
            );

            // Места освободились — лист ожидания обрабатывается
            // в той же транзакции (п. 8.3).
            $this->waitlist->process($event);
        });

        DB::afterCommit(function () use ($event, $registration, $reason): void {
            $registration->team->activeMemberships()->with('user')->get()
                ->each(fn ($membership) => $membership->user?->notify(
                    new TeamExcludedFromEvent($event, $registration->team, $reason),
                ));
        });
    }

    /** Условия переходов из таблицы п. 7.5, проверяемые до транзакции. */
    private function assertConditions(Event $event, EventStatus $from, EventStatus $to): void
    {
        $now = now();

        // Черновик → Регистрация открыта: окончание регистрации в будущем.
        // Регистрация закрыта → открыта: окончание регистрации продлено заранее.
        if ($to === EventStatus::RegistrationOpen
            && $event->registration_ends_at->lessThanOrEqualTo($now)) {
            throw ValidationException::withMessages([
                'status' => __($from === EventStatus::Draft
                    ? 'messages.open_registration_in_future'
                    : 'messages.reopen_registration_not_extended'),
            ]);
        }

        // Возврат в «Черновик» — только если нет ни одной регистрации,
        // включая лист ожидания и отменённые (п. 7.5).
        if ($to === EventStatus::Draft && $event->registrations()->exists()) {
            throw ValidationException::withMessages([
                'status' => __('messages.close_registration_blocked_registrations'),
            ]);
        }

        // «Завершено» — только после фактического окончания мероприятия.
        if ($to === EventStatus::Completed && $event->ends_at->greaterThan($now)) {
            throw ValidationException::withMessages([
                'status' => __('messages.complete_before_end'),
            ]);
        }
    }

    /** Отмена мероприятия прекращает все действующие регистрации (п. 7.5). */
    private function cancelActiveRegistrations(Event $event): void
    {
        $event->activeRegistrations()->update([
            'status' => RegistrationStatus::CancelledByEvent->value,
        ]);
    }

    /** При закрытии регистрации лист ожидания истекает (п. 8.3). */
    private function expireWaitlist(Event $event): void
    {
        $event->registrations()
            ->where('status', RegistrationStatus::Waitlist->value)
            ->with('team')
            ->get()
            ->each(function (EventRegistration $registration) use ($event): void {
                $registration->update(['status' => RegistrationStatus::WaitlistExpired->value]);

                DB::afterCommit(fn () => $registration->team?->captain?->notify(
                    new WaitlistExpired($event, $registration->team->name),
                ));
            });
    }

    private function notifyCancellation(Event $event, string $reason): void
    {
        // Все участники команд, у которых была действующая регистрация (п. 9.1);
        // письма об отмене — через очередь (п. 9.2).
        $event->registrations()
            ->where('status', RegistrationStatus::CancelledByEvent->value)
            ->with('team.activeMemberships.user')
            ->get()
            ->each(fn (EventRegistration $registration) => $registration->team?->activeMemberships
                ->each(function ($membership) use ($event, $reason): void {
                    $user = $membership->user;

                    if ($user === null) {
                        return;
                    }

                    $user->notify(new EventCancelled($event, $reason));

                    Mail::to($user->email)->queue(new EventCancelledMail($event, $reason, $user->name));
                }));
    }
}
