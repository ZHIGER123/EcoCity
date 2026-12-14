<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use App\Services\MembershipException;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Членство в команде: выход, исключение, передача капитанства (п. 6.5).
 */
class TeamMembershipController extends Controller
{
    /** Выход участника; капитан-одиночка расформировывает команду. */
    public function leave(Request $request, Team $team, TeamMembershipService $service): RedirectResponse
    {
        try {
            $service->leave($request->user(), $team);
        } catch (MembershipException $e) {
            return redirect()->route('teams.show', $team)->with('error', $e->getMessage());
        }

        if ($team->fresh()->is_dissolved) {
            return redirect()->route('teams.index')
                ->with('success', __('messages.team_dissolved', ['team' => $team->name]));
        }

        return redirect()->route('teams.index')
            ->with('success', __('messages.left_team', ['team' => $team->name]));
    }

    /** Исключение участника капитаном (кроме себя, п. 6.5). */
    public function remove(Request $request, Team $team, User $member, TeamMembershipService $service): RedirectResponse
    {
        $this->authorize('manage', $team);

        try {
            $service->remove($request->user(), $team, $member);
        } catch (MembershipException $e) {
            return redirect()->route('teams.show', $team)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team)
            ->with('success', __('messages.member_removed', ['name' => $member->name]));
    }

    /**
     * Передача капитанства участнику своей команды.
     * Требуется подтверждение текущим паролем капитана (п. 6.5).
     */
    public function transferCaptaincy(Request $request, Team $team, TeamMembershipService $service): RedirectResponse
    {
        $this->authorize('manage', $team);

        $validated = $request->validate([
            'user_id' => ['required', 'integer'],
            'password' => ['required', 'string'],
        ]);

        $newCaptain = User::query()->find($validated['user_id']);

        if ($newCaptain === null) {
            return redirect()->route('teams.show', $team)
                ->with('error', __('messages.member_not_found'));
        }

        try {
            $service->transferCaptaincy($request->user(), $team, $newCaptain, $validated['password']);
        } catch (MembershipException $e) {
            return redirect()->route('teams.show', $team)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team)
            ->with('success', __('messages.captainship_transferred', ['name' => $newCaptain->name]));
    }
}
