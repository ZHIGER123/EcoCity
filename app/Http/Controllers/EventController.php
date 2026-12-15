<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\EventRegistration;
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
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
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
        // Черновик видит только администратор, остальные — 404 (п. 7.5);
        // запрет маскируется под отсутствие страницы, а не как отказ в доступе.
        abort_unless($event->status !== EventStatus::Draft || auth()->user()?->isAdmin(), 404);

        // Действующие и все регистрации с составами — фиксированный
        // набор запросов, без N+1 (п. 7.4).
        $event->load(['direction', 'statusHistory.changer']);

        $registrations = $event->registrations()
            ->with(['team.captain:id,name', 'participants.user:id,name'])
            ->orderBy('id')
            ->get();

        $confirmed = $registrations->filter(
            fn ($r) => $r->status === RegistrationStatus::Confirmed,
        );

        $waitlistCount = $registrations->filter(
            fn ($r) => $r->status === RegistrationStatus::Waitlist,
        )->count();

        // Статус регистрации своей команды для капитана и участников.
        $user = auth()->user();
        $myTeamRegistration = null;
        $captainTeam = null;

        if ($user !== null) {
            $activeTeam = $user->activeTeam;

            $myTeamRegistration = $activeTeam === null
                ? null
                : $registrations->firstWhere('team_id', $activeTeam->id);

            // Действия капитана доступны на странице его активной команды.
            if ($activeTeam !== null && ! $activeTeam->is_dissolved && $activeTeam->captain_id === $user->id) {
                $captainTeam = $activeTeam;
            }
        }

        // Позиция команды в листе ожидания — капитану (п. 8.3).
        $waitlistPosition = $myTeamRegistration?->status === RegistrationStatus::Waitlist
            ? EventRegistration::query()
                ->where('event_id', $event->id)
                ->where('status', RegistrationStatus::Waitlist->value)
                ->where('waitlisted_at', '<=', $myTeamRegistration->waitlisted_at)
                ->count()
            : null;

        return view('events.show', [
            'event' => $event,
            'registrations' => $registrations,
            'confirmed' => $confirmed,
            'waitlistCount' => $waitlistCount,
            'takenSeats' => $event->takenSeats(),
            'myTeamRegistration' => $myTeamRegistration,
            'waitlistPosition' => $waitlistPosition,
            'captainTeam' => $captainTeam,
            'isCaptainOfTeam' => $captainTeam !== null,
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
            // По количеству свободных мест: сначала самые свободные.
            'free_seats' => $query->orderByRaw('(max_participants - COALESCE(taken_seats, 0)) DESC, starts_at ASC'),
            // По дате (по умолчанию): ближайшие предстоящие сначала, затем
            // прошедшие в обратном порядке (п. 7.3). Три члена сортировки:
            // флаг группы, дата внутри предстоящих (ASC) и дата внутри
            // прошедших (DESC — NULL-даты равны, решает третий член).
            default => $query
                ->orderByRaw('CASE WHEN starts_at >= NOW() THEN 0 ELSE 1 END ASC')
                ->orderByRaw('CASE WHEN starts_at >= NOW() THEN starts_at END ASC')
                ->orderByRaw('starts_at DESC'),
        };
    }
}
