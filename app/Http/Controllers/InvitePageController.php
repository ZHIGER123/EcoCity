<?php

namespace App\Http\Controllers;

use App\Models\TeamInvite;
use App\Services\InvalidInviteException;
use App\Services\MembershipException;
use App\Services\TeamInviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Страница приглашения /invite/{token} (п. 6.6).
 * Доступна гостю: кнопки «Войти»/«Зарегистрироваться» с возвратом сюда;
 * авторизованный пользователь подтверждает вступление POST-запросом.
 * Невалидный/просроченный/отозванный/исчерпанный токен — одно и то же
 * сообщение и 404 без раскрытия причины.
 */
class InvitePageController extends Controller
{
    public function show(string $token): View
    {
        $invite = TeamInvite::query()
            ->where('token_hash', hash('sha256', $token))
            ->with('team.captain:id,name')
            ->first();

        // Одинаковый ответ для всех причин недействительности (п. 6.6).
        if ($invite === null || ! $invite->status_valid || $invite->team->is_dissolved) {
            abort(404, __('messages.invalid_invite'));
        }

        $team = $invite->team;

        return view('invite.show', [
            'team' => $team,
            'token' => $token,
            'membersCount' => $team->activeMemberships()->count(),
            'membersLimit' => (int) config('ecocity.max_team_size'),
        ]);
    }

    /** Подтверждение вступления POST-запросом авторизованным пользователем. */
    public function join(Request $request, string $token, TeamInviteService $service): RedirectResponse
    {
        try {
            $team = $service->joinByToken($token, $request->user());
        } catch (InvalidInviteException $e) {
            // Одна и та же причина для всех случаев + 404 (п. 6.6).
            abort(404, __('messages.invalid_invite'));
        } catch (MembershipException $e) {
            // Правила членства и раздела 8.4: причина выводится, операция не выполняется (п. 6.6).
            return redirect()->route('invite.show', $token)->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team)
            ->with('success', __('messages.joined_team', ['team' => $team->name]));
    }
}
