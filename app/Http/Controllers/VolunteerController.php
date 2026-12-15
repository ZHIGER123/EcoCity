<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\StoreVolunteerApplicationRequest;
use App\Models\ActivityDirection;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Страница «Как стать волонтёром» (п. 4.4): инструкция из 5 шагов
 * и форма предварительной заявки — только для гостей.
 */
class VolunteerController extends Controller
{
    private const RATE_LIMIT_WINDOW = 3600;

    public function show(): View
    {
        return view('pages.volunteer', [
            'directions' => ActivityDirection::orderBy('name')->get(['id', 'name']),
            'availableTimeOptions' => $this->timeOptions(),
        ]);
    }

    public function submit(StoreVolunteerApplicationRequest $request, VolunteerApplicationService $service): RedirectResponse
    {
        // Форма только для гостей; авторизованный попадает сюда только в обход UI.
        if ($request->user() !== null) {
            return redirect()->route('teams.index');
        }

        // Honeypot-ловушка для ботов (п. 4.4): заполнено — имитируем успех,
        // ничего не сохраняя.
        if (trim((string) $request->input('website', '')) !== '') {
            return redirect()->route('volunteer.thanks', ['application' => 0]);
        }

        $email = mb_strtolower(trim($request->string('email')->toString()));

        // Существующий пользователь — сообщение со ссылкой на вход (п. 4.4).
        if (User::query()->where('email', $email)->exists()) {
            return back()->withErrors([
                'email' => __('messages.volunteer_email_registered'),
            ])->onlyInput('email', 'name', 'phone', 'participation_format', 'team_name', 'comment');
        }

        // Повторная заявка в статусе «На рассмотрении» (п. 4.4).
        $pending = VolunteerApplication::query()
            ->where('email', $email)
            ->where('status', VolunteerApplicationStatus::Pending->value)
            ->exists();

        if ($pending) {
            return back()->withErrors([
                'email' => __('messages.volunteer_application_pending'),
            ])->onlyInput('email', 'name', 'phone', 'participation_format', 'team_name', 'comment');
        }

        // Rate limit по IP: не более volunteer_form_rate_limit заявок в час (п. 4.4).
        $limit = (int) config('ecocity.volunteer_form_rate_limit');
        $key = 'volunteer-form:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $seconds = RateLimiter::availableIn($key);

            abort(429, __('messages.too_many_volunteer_submissions', ['seconds' => $seconds]));
        }

        RateLimiter::hit($key, self::RATE_LIMIT_WINDOW);

        $application = $service->submit(new VolunteerApplication([
            ...$request->validatedPayload(),
            'ip' => $request->ip(),
        ]));

        return redirect()->route('volunteer.thanks', ['application' => $application->id]);
    }

    public function thanks(Request $request): View
    {
        return view('pages.volunteer-thanks', [
            'applicationId' => (int) $request->integer('application'),
        ]);
    }

    /** Варианты удобного времени (п. 4.4). @return array<string, string> */
    private function timeOptions(): array
    {
        return [
            'weekday_morning' => 'Будние дни утром',
            'weekday_evening' => 'Будние дни вечером',
            'weekend' => 'Выходные дни',
        ];
    }
}
