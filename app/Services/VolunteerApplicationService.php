<?php

namespace App\Services;

use App\Enums\TeamJoinRequestStatus;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Enums\VolunteerParticipationFormat;
use App\Mail\ApplicationRejectedMail;
use App\Mail\TemporaryPasswordMail;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\JoinRequestCreated;
use App\Notifications\VolunteerApplicationCreated;
use App\Support\RandomPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Рассмотрение заявок волонтёров (п. 5.4).
 * Одобрение выполняется в одной транзакции; защита от двойной обработки —
 * блокировка строки заявки с проверкой статуса (в том числе при гонке админов).
 */
class VolunteerApplicationService
{
    /**
     * Подача заявки волонтёром (форма /volunteer, п. 4, п. 9.1).
     * Все администраторы получают уведомление после фиксации транзакции.
     */
    public function submit(VolunteerApplication $application): VolunteerApplication
    {
        $application->save();

        DB::afterCommit(function () use ($application): void {
            User::query()->where('role', UserRole::Admin)->get()
                ->each(fn (User $admin) => $admin->notify(
                    new VolunteerApplicationCreated($application),
                ));
        });

        return $application;
    }

    /**
     * Одобрение заявки. Возвращает предупреждения для страницы результата.
     * Бросает ApplicationProcessedException, если заявка уже рассмотрена
     * или пользователь с таким email существует (заявка остаётся на рассмотрении).
     *
     * @return string[] предупреждения
     */
    public function approve(VolunteerApplication $application): array
    {
        $warnings = [];

        DB::transaction(function () use ($application, &$warnings): void {
            // Атомарная защита от двойной обработки двумя админами.
            $application = VolunteerApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($application->status !== VolunteerApplicationStatus::Pending) {
                throw new ApplicationProcessedException(__('messages.volunteer_application_processed', ['id' => $application->id]));
            }

            if (User::query()->where('email', $application->email)->exists()) {
                // Email занят: одобрение отклоняется, заявка остаётся на рассмотрении.
                throw new ApplicationProcessedException(__('messages.email_taken'));
            }

            $temporaryPassword = RandomPassword::generate(12);

            $user = User::create([
                'name' => $application->name,
                'email' => $application->email,
                'phone' => $application->phone,
                'password' => $temporaryPassword,
            ]);
            // must_change_password не в $fillable (п. 3.5) — задаётся только сервисом.
            $user->forceFill(['must_change_password' => true])->save();

            $application->forceFill([
                'status' => VolunteerApplicationStatus::Approved,
                'decided_at' => now(),
            ])->save();

            $team = $this->findTeamByName((string) ($application->team_name ?? ''));

            if ($team !== null) {
                TeamJoinRequest::create([
                    'user_id' => $user->id,
                    'team_id' => $team->id,
                    'status' => TeamJoinRequestStatus::Pending,
                ]);

                // Капитан получает уведомление о новой заявке на вступление.
                $team->captain?->notify(new JoinRequestCreated($user, $team));
            } elseif ($application->participation_format === VolunteerParticipationFormat::Team) {
                $warnings[] = __('messages.team_not_found_warning');
            }

            Mail::to($application->email)->send(new TemporaryPasswordMail($user, $temporaryPassword));
        });

        return $warnings;
    }

    /** Отклонение с обязательной причиной не менее 10 символов и письмом заявителю. */
    public function reject(VolunteerApplication $application, string $reason): void
    {
        DB::transaction(function () use ($application, $reason): void {
            $application = VolunteerApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($application->status !== VolunteerApplicationStatus::Pending) {
                throw new ApplicationProcessedException(__('messages.volunteer_application_processed', ['id' => $application->id]));
            }

            $application->forceFill([
                'status' => VolunteerApplicationStatus::Rejected,
                'decided_at' => now(),
                'decision_comment' => $reason,
            ])->save();

            Mail::to($application->email)->send(new ApplicationRejectedMail($application, $reason));
        });
    }

    /**
     * Поиск активной команды по названию без учёта регистра
     * и лишних пробелов — той же нормализацией, что и в
     * генерируемом столбце unique_name_ci таблицы teams.
     */
    private function findTeamByName(string $name): ?Team
    {
        $name = trim($name);

        if ($name === '') {
            return null;
        }

        $normalized = mb_strtolower(preg_replace('/\s+/', ' ', $name));

        return Team::query()->active()
            ->whereRaw("LOWER(REGEXP_REPLACE(name, '\\\\s+', ' ')) = ?", [$normalized])
            ->first();
    }
}
