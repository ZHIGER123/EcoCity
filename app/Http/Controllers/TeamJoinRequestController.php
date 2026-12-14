<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Services\JoinRequestException;
use App\Services\MembershipException;
use App\Services\TeamJoinRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Заявки на вступление в команду (п. 6.4):
 * подача, отзыв, одобрение и отклонение капитаном.
 */
class TeamJoinRequestController extends Controller
{
    /** Подача заявки со страницы команды. */
    public function store(Request $request, Team $team, TeamJoinRequestService $service): RedirectResponse
    {
        $user = $request->user();

        try {
            $service->submit($user, $team);
        } catch (JoinRequestException $e) {
            return redirect()->route('teams.show', $team)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team)
            ->with('success', __('messages.join_request_submitted', ['team' => $team->name]));
    }

    /** Отзыв собственной заявки, пока она на рассмотрении. */
    public function withdraw(Request $request, TeamJoinRequest $joinRequest, TeamJoinRequestService $service): RedirectResponse
    {
        try {
            $service->withdraw($joinRequest, $request->user());
        } catch (JoinRequestException $e) {
            return redirect()->route('teams.show', $joinRequest->team)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $joinRequest->team)
            ->with('success', __('messages.join_request_withdrawn'));
    }

    /** Одобрение заявки капитаном (п. 6.4). */
    public function approve(Request $request, TeamJoinRequest $joinRequest, TeamJoinRequestService $service): RedirectResponse
    {
        $this->authorize('manage', $joinRequest->team);

        try {
            $service->approve($joinRequest, $request->user());
        } catch (JoinRequestException | MembershipException $e) {
            return redirect()->route('teams.show', $joinRequest->team)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $joinRequest->team)
            ->with('success', __('messages.join_request_approved', ['name' => $joinRequest->user?->name ?? '']));
    }

    /** Отклонение заявки капитаном с необязательным комментарием (п. 6.4). */
    public function reject(Request $request, TeamJoinRequest $joinRequest, TeamJoinRequestService $service): RedirectResponse
    {
        $this->authorize('manage', $joinRequest->team);

        $validated = $request->validate([
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->reject($joinRequest, $validated['comment'] ?? null);
        } catch (JoinRequestException $e) {
            return redirect()->route('teams.show', $joinRequest->team)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $joinRequest->team)
            ->with('success', __('messages.join_request_rejected'));
    }
}
