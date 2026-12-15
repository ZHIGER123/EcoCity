<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

/**
 * Уведомления пользователя (п. 9.1): список с пагинацией,
 * отметка одного и всех прочитанными (POST).
 * Пользователь видит и отмечает только свои уведомления —
 * чужой идентификатор даёт 404 (п. 3.5).
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('notifications.index', [
            'notifications' => $user->notifications()->paginate(15)->withQueryString(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Отметить одно уведомление прочитанным. */
    public function markRead(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        // Чужое уведомление — 404 (п. 9.1): UUID подставлен в scoped-поиск ниже.
        $notification = $request->user()->notifications()->whereKey($notification->getKey())->firstOrFail();

        $notification->markAsRead();

        return redirect()->route('notifications.index');
    }

    /** Отметить все уведомления прочитанными. */
    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->route('notifications.index');
    }
}
