<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Enums\TeamJoinRequestStatus;
use App\Http\Requests\StoreTeamRequest;
use App\Http\Requests\UpdateTeamRequest;
use App\Models\Team;
use App\Services\AlreadyInTeamException;
use App\Services\TeamService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Список, создание и редактирование команд (п. 6.1, 6.3).
 */
class TeamController extends Controller
{
    /**
     * /teams: поиск по названию, фильтр «есть свободные места»,
     * сортировки, пагинация 12. Расформированные скрыты;
     * администратор включает их фильтром. Без N+1.
     */
    public function index(Request $request): View
    {
        $maxTeamSize = (int) config('ecocity.max_team_size');

        $query = Team::query()
            ->with('captain:id,name')
            ->withCount([
                // Количество участников (текущий состав).
                'activeMemberships as members_count',
                // Мероприятия с подтверждённой регистрацией (п. 6.1).
                'registrations as confirmed_registrations_count' => fn (Builder $q) => $q
                    ->where('status', RegistrationStatus::Confirmed->value),
            ]);

        // Расформированные по умолчанию скрыты; админ включает их фильтром.
        $withDissolved = $request->boolean('with_dissolved') && $request->user()?->isAdmin();

        if (! $withDissolved) {
            $query->active();
        }

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->searchByName($search);
        }

        if ($request->query('free_places') === '1') {
            $query->withFreePlaces($maxTeamSize);
        }

        $sort = (string) $request->query('sort', 'name');
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        match ($sort) {
            'members' => $query->orderBy('members_count', $dir)->orderBy('name'),
            default => $query->orderBy('name', $dir),
        };

        return view('teams.index', [
            'teams' => $query->paginate(12)->withQueryString(),
            'search' => $search,
            'freePlaces' => $request->query('free_places') === '1',
            'withDissolved' => $withDissolved,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    /**
     * Страница команды (п. 6.2): состав с датами вступления, регистрации.
     * Для пользователя без команды — заявка/отзыв; капитану — блок управления;
     * админу — все регистрации (включая отменённые) и история членства.
     */
    public function show(Request $request, Team $team): View
    {
        $user = $request->user();

        $members = $team->activeMemberships()
            ->with('user:id,name,email')
            ->orderBy('joined_at')
            ->get();

        // Пользователь видит действующие регистрации; админ — все (п. 6.2).
        $registrationsQuery = $team->registrations()->with('event:id,title,status,starts_at');

        if (! $user->isAdmin()) {
            $registrationsQuery->whereNotIn('status', [
                RegistrationStatus::CancelledByTeam->value,
                RegistrationStatus::ExcludedByAdmin->value,
                RegistrationStatus::CancelledByEvent->value,
                RegistrationStatus::WaitlistExpired->value,
            ]);
        }

        // Своя заявка в эту команду (для блока «Подать заявку»/«Отозвать»).
        $myJoinRequest = $team->joinRequests()
            ->where('user_id', $user->id)
            ->whereIn('status', [TeamJoinRequestStatus::Pending->value])
            ->first();

        // Заявки на рассмотрение — видны капитану и админу (п. 6.2, 6.4).
        $pendingRequests = collect();

        if ($team->captain_id === $user->id || $user->isAdmin()) {
            $pendingRequests = $team->joinRequests()
                ->pending()
                ->with('user:id,name,email')
                ->orderBy('created_at')
                ->get();
        }

        // История членства — только админу (п. 6.2).
        $membershipHistory = $user->isAdmin()
            ? $team->memberships()->with('user:id,name')->orderByDesc('joined_at')->get()
            : collect();

        $isCaptain = $team->captain_id === $user->id && ! $team->is_dissolved;

        return view('teams.show', [
            'team' => $team,
            'members' => $members,
            'membersCount' => $members->count(),
            'membersLimit' => (int) config('ecocity.max_team_size'),
            'registrations' => $registrationsQuery->latest('created_at')->get(),
            'myJoinRequest' => $myJoinRequest,
            'pendingRequests' => $pendingRequests,
            'membershipHistory' => $membershipHistory,
            'isCaptain' => $isCaptain,
            'isAdmin' => $user->isAdmin(),
            'canManage' => $isCaptain,
            'canEdit' => $user->can('update', $team),
        ]);
    }

    /** Форма создания команды (п. 6.3). */
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        $this->authorize('create', Team::class);

        if ($user->activeTeam()->exists()) {
            return redirect()
                ->route('teams.show', $user->activeTeam()->firstOrFail())
                ->with('error', __('messages.already_in_team', [
                    'team' => $user->activeTeam()->firstOrFail()->name,
                ]));
        }

        return view('teams.create');
    }

    /** Сохранение новой команды: создатель — капитан и участник (п. 6.3). */
    public function store(StoreTeamRequest $request, TeamService $service): RedirectResponse
    {
        $this->authorize('create', Team::class);
        try {
            $team = $service->create($request->user(), $request->validated('name'), $request->validated('description'));
        } catch (AlreadyInTeamException $e) {
            return redirect()->route('teams.index')->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team)->with('success', __('messages.team_created'));
    }

    /** Форма редактирования названия и описания (п. 6.3). */
    public function edit(Request $request, Team $team): View
    {
        $this->authorize('update', $team);

        return view('teams.edit', ['team' => $team]);
    }

    /** Сохранение правок названия и описания капитаном (п. 6.3). */
    public function update(UpdateTeamRequest $request, Team $team, TeamService $service): RedirectResponse
    {
        $this->authorize('update', $team);

        $service->update($team, $request->validated('name'), $request->validated('description'));

        return redirect()->route('teams.show', $team)->with('success', __('messages.team_updated'));
    }
}
