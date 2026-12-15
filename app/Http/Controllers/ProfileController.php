<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\RegistrationParticipant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /** Профиль: данные, команда, предпочтения из заявки волонтёра, «Мои мероприятия» (п. 5.3). */
    public function show(): View
    {
        $user = Auth::user();

        return view('profile.show', [
            'user' => $user,
            'team' => $user->team()->first(),
            'isCaptain' => $user->captainedTeams()->exists(),
            'preferences' => $user->volunteerApplication()->first(),
            'upcoming' => $this->myParticipants($user, EventStatus::Completed, negated: true),
            'history' => $this->myParticipants($user, EventStatus::Completed, negated: false),
        ]);
    }

    public function edit(): View
    {
        return view('profile.edit', ['user' => Auth::user()]);
    }

    public function passwordForm(): View
    {
        return view('profile.password', ['user' => Auth::user()]);
    }

    /** Уникальность имени/email/телефона проверяется без учёта собственной записи (п. 5.3). */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $user->fill($request->validated())->save();

        return redirect()->route('profile.show')->with('success', __('messages.profile_updated'));
    }

    /** Смена пароля с вводом текущего; все другие сессии завершаются (п. 5.3). */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user): void {
            $user->forceFill([
                'password' => $request->validated('password'),
                'must_change_password' => false,
            ])->save();

            // Сессии хранятся в БД: завершаем все сессии, кроме текущей.
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        });

        return redirect()->route('profile.show')->with('success', __('messages.password_changed'));
    }

    /**
     * «Мои мероприятия»: пользователь включён в снимок состава подтверждённой
     * регистрации своей команды. История — завершённые мероприятия с отметкой
     * присутствия; вступивший после закрытия регистрации в снимок не попадает
     * и в истории не отображается (п. 5.3, п. 8.5).
     */
    private function myParticipants(User $user, EventStatus $status, bool $negated): Collection
    {
        $participants = RegistrationParticipant::query()
            ->where('registration_participants.user_id', $user->id)
            ->whereHas('registration', fn ($q) => $q->where('status', RegistrationStatus::Confirmed))
            ->whereHas('registration.event', fn ($q) => $negated
                ? $q->where('status', '!=', $status->value)
                : $q->where('status', $status->value))
            ->with('registration.event.direction', 'attendanceMark')
            ->get();

        // Сортировка по началу мероприятия (после загрузки — без коррелирующих подзапросов).
        return $participants->sortBy(fn ($p) => $p->registration->event->starts_at)->values();
    }
}
