<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Публичный список и страница мероприятия (п. 7.3, 7.4).
 * Гость и пользователь видят все статусы, кроме черновиков;
 * администратор — все мероприятия.
 */
class EventController extends Controller
{
    private const PER_PAGE = 9;

    public function index(Request $request): View
    {
        $user = $request->user();

        // Фильтры и сортировки п. 7.3 — только GET, работает без JavaScript.
        $query = Event::query()
            ->visibleTo($user)
            ->withTakenSeats()
            ->with(['direction:id,name,placeholder_path']);

        $filters = $this->filters($request);
        $sort = (string) $request->query('sort', 'date');

        if ($filters['direction'] !== null) {
            $query->where('activity_direction_id', $filters['direction']);
        }

        if ($filters['status'] !== null) {
            $query->where('status', $filters['status']);
        }

        if ($filters['search'] !== '') {
            $query->search($filters['search']);
        }

        $query->heldBetween(
            $filters['from'] !== '' ? $filters['from'] : null,
            $filters['to'] !== '' ? $filters['to'] : null,
        );

        if ($request->boolean('free_places')) {
            $query->withFreePlaces();
        }

        $this->applySort($query, $sort);

        $events = $query->paginate(self::PER_PAGE)->withQueryString();

        // Статус регистрации своей команды на карточках — капитану (п. 7.3).
        // Условная загрузка: один запрос для всех карточек страницы, без N+1.
        $activeTeam = $user?->activeTeam;

        if ($activeTeam !== null) {
            $events->load(['registrations' => fn ($q) => $q
                ->whereIn('status', [\App\Enums\RegistrationStatus::Confirmed->value, \App\Enums\RegistrationStatus::Waitlist->value])
                ->where('team_id', $activeTeam->id)]);
        }

        return view('events.index', [
            'events' => $events,
            'directions' => ActivityDirection::orderBy('name')->get(['id', 'name']),
            'statuses' => array_map(
                fn (EventStatus $s) => ['value' => $s->value, 'label' => $s->label()],
                EventStatus::cases(),
            ),
            'filters' => $filters,
            'sort' => $sort,
            'myTeamId' => $activeTeam?->id,
        ]);
    }

    public function show(Event $event): View
    {
        // Черновик видит только администратор, остальные — 404 (п. 7.5).
        $this->authorize('view', $event);

        // Действующие и все регистрации с составами — фиксированный
        // набор запросов, без N+1 (п. 7.4).
        $event->load(['direction', 'statusHistory.changer']);

        $registrations = $event->registrations()
            ->with(['team.captain:id,name', 'participants.user:id,name'])
            ->orderBy('id')
            ->get();

        $confirmed = $registrations->filter(
            fn ($r) => $r->status === \App\Enums\RegistrationStatus::Confirmed,
        );

        $waitlistCount = $registrations->filter(
            fn ($r) => $r->status === \App\Enums\RegistrationStatus::Waitlist,
        )->count();

        // Статус регистрации своей команды для капитана и участников.
        $user = auth()->user();
        $myTeamRegistration = null;

        if ($user !== null) {
            $activeTeam = $user->activeTeam;

            $myTeamRegistration = $activeTeam === null
                ? null
                : $registrations->firstWhere('team_id', $activeTeam->id);
        }

        return view('events.show', [
            'event' => $event,
            'registrations' => $registrations,
            'confirmed' => $confirmed,
            'waitlistCount' => $waitlistCount,
            'takenSeats' => $event->takenSeats(),
            'myTeamRegistration' => $myTeamRegistration,
            'isCaptainOfTeam' => $user !== null
                && $user->captainedTeams()->whereNot('is_dissolved', true)->exists(),
        ]);
    }

    /** @return array{direction: ?int, status: ?string, search: string, from: string, to: string} */
    private function filters(Request $request): array
    {
        $direction = $request->query('direction', '');
        $status = $request->query('status', '');

        return [
            'direction' => ctype_digit((string) $direction) && $direction !== '' ? (int) $direction : null,
            // Некорректное значение фильтра статуса просто не применяется.
            'status' => in_array($status, array_column(EventStatus::cases(), 'value'), true) ? $status : null,
            'search' => trim((string) $request->query('search', '')),
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ];
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            // По дате: ближайшие предстоящие сначала, затем прошедшие
            // в обратном порядке (п. 7.3).
            'date' => $query->orderByRaw(
                'CASE WHEN starts_at >= NOW() THEN UNIX_TIMESTAMP(starts_at) ELSE -UNIX_TIMESTAMP(starts_at) END ASC',
            ),
            // По количеству свободных мест: сначала самые свободные.
            'free_seats' => $query->orderByRaw('(max_participants - COALESCE(taken_seats, 0)) DESC, starts_at ASC'),
            default => $query->orderByRaw(
                'CASE WHEN starts_at >= NOW() THEN UNIX_TIMESTAMP(starts_at) ELSE -UNIX_TIMESTAMP(starts_at) END ASC',
            ),
        };
    }
}
