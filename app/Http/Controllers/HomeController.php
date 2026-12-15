<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\User;
use App\Services\StatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Публичный сайт (модуль A, п. 4): главная страница, /about.
 * Мероприятия и волонтёрская форма — в отдельных контроллерах.
 */
class HomeController extends Controller
{
    /** Ровно 3 ближайших карточки: сначала «Регистрация открыта» по возрастанию даты, затем «Регистрация закрыта» в будущем (п. 4). */
    private const HOME_EVENT_LIMIT = 3;

    public function __construct(private readonly StatsService $stats) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $upcoming = Event::query()
            ->visibleTo($user)
            ->withTakenSeats()
            ->with(['direction:id,name,placeholder_path'])
            ->whereIn('status', [EventStatus::RegistrationOpen->value, EventStatus::RegistrationClosed->value])
            ->where('starts_at', '>=', now())
            ->orderByRaw('FIELD(status, ?, ?)', [EventStatus::RegistrationOpen->value, EventStatus::RegistrationClosed->value])
            ->orderBy('starts_at')
            ->limit(self::HOME_EVENT_LIMIT)
            ->get();

        // Ближайшее мероприятие в призыве для участника команды (п. 4).
        $nearestEvent = $upcoming->firstWhere('status', EventStatus::RegistrationOpen->value);

        return view('home', [
            'events' => $upcoming,
            'stats' => $this->stats->get(),
            'callToAction' => $this->callToAction($user, $nearestEvent),
        ]);
    }

    public function about(): View
    {
        // Направления с количеством опубликованных (не черновиков)
        // мероприятий — один агрегат, без N+1 (п. 4).
        $directions = ActivityDirection::query()
            ->withCount(['events as published_events_count' => fn ($q) => $q
                ->where('status', '!=', EventStatus::Draft->value)])
            ->orderBy('name')
            ->get();

        return view('pages.about', [
            'directions' => $directions,
            'stats' => $this->stats->get(),
        ]);
    }

    /**
     * Призыв в баннере по роли (п. 4): гость — стать волонтёром,
     * пользователь без команды — найти команду, в команде — ближайшее
     * мероприятие со списком или все мероприятия.
     *
     * @return array{href: string, label: string}
     */
    private function callToAction(?User $user, ?Event $nearestEvent): array
    {
        if ($user === null) {
            return ['href' => '/volunteer', 'label' => 'Стать волонтёром'];
        }

        $activeTeam = $user->activeTeam;

        if ($activeTeam === null) {
            return ['href' => '/teams', 'label' => 'Найти команду'];
        }

        return $nearestEvent === null
            ? ['href' => '/events', 'label' => 'Смотреть мероприятия']
            : ['href' => "/events/{$nearestEvent->id}", 'label' => 'Ближайшее мероприятие'];
    }
}
