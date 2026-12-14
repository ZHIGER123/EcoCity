<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvite;
use App\Services\TeamInviteService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Управление приглашениями капитаном (п. 6.6).
 */
class TeamInviteController extends Controller
{
    /** Список приглашений команды: даты, использования, статус — без токенов. */
    public function index(Request $request, Team $team): View
    {
        $this->authorize('manage', $team);

        $invites = $team->invites()
            ->latest()
            ->paginate(15);

        return view('teams.invites.index', [
            'team' => $team,
            'invites' => $invites,
            // Токен показывается один раз — сразу после создания.
            'newToken' => $request->session()->get('invite_token'),
        ]);
    }

    /** Создание ссылки-приглашения: токен показывается один раз. */
    public function store(Request $request, Team $team, TeamInviteService $service): RedirectResponse
    {
        $this->authorize('manage', $team);

        [$invite, $token] = $service->create($team, $request->user());

        return redirect()
            ->route('teams.invites.index', $team)
            ->with('success', __('messages.invite_created'))
            ->with('invite_token', $token);
    }

    /** Досрочный отзыв приглашения капитаном. */
    public function revoke(Request $request, TeamInvite $invite, TeamInviteService $service): RedirectResponse
    {
        $this->authorize('manage', $invite->team);

        $service->revoke($invite);

        return redirect()->route('teams.invites.index', $invite->team)
            ->with('success', __('messages.invite_revoked'));
    }
}
