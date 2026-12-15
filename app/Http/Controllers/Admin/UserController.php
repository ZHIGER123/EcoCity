<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\UserBlockedException;
use App\Services\UserBlockService;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    /**
     * Таблица пользователей: поиск по подстроке имени/email/телефона (в любом
     * формате), фильтры «в команде/без команды» и «активен/заблокирован»,
     * сортировки, пагинация 15 (п. 5.5). Без N+1.
     */
    public function index(Request $request): View
    {
        $users = $this->filteredQuery($request)
            ->with(['team:id,name', 'captainedTeams:id,name'])
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => (string) $request->query('search', ''),
            'teamFilter' => (string) $request->query('team', ''),
            'blockedFilter' => (string) $request->query('blocked', ''),
            'sort' => (string) $request->query('sort', ''),
            'dir' => (string) $request->query('dir', ''),
        ]);
    }

    /**
     * Экспорт текущей выборки (с фильтрами и сортировкой, без пагинации):
     * UTF-8 с BOM, разделитель «;», русские заголовки, потоковая выдача (п. 5.5).
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', User::class);

        $query = $this->filteredQuery($request);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');

            // BOM для корректного открытия в Microsoft Excel.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Имя', 'Телефон', 'Email', 'Команда', 'Статус', 'Дата регистрации'], ';');

            foreach ($query->lazy() as $user) {
                fputcsv($out, [
                    $user->name,
                    Phone::format($user->phone),
                    $user->email,
                    $user->activeTeam?->name ?? '',
                    $user->is_blocked ? 'Заблокирован' : 'Активен',
                    $user->created_at->format('d.m.Y H:i'),
                ], ';');
            }

            fclose($out);
        }, 'users-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Блокировка: причина обязательна, правила п. 5.5 / п. 6.5. */
    public function block(Request $request, User $user, UserBlockService $service): RedirectResponse
    {
        $this->authorize('block', $user);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        try {
            $service->block($user, $validated['reason'], $request->user());
        } catch (UserBlockedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('messages.user_blocked_ok'));
    }

    public function unblock(Request $request, User $user, UserBlockService $service): RedirectResponse
    {
        $this->authorize('unblock', $user);

        $service->unblock($user);

        // Разблокировка — действие администратора, пишется в журнал (п. 9.3).
        app(AuditLogger::class)->log($request->user(), 'user_unblocked', 'user', $user->id, [
            'is_blocked' => true,
        ], ['is_blocked' => false]);

        return back()->with('success', __('messages.user_unblocked'));
    }

    /** Общий фильтрующий запрос для таблицы и экспорта. */
    private function filteredQuery(Request $request): Builder
    {
        return User::query()
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = trim((string) $request->query('search'));
                $escaped = str_replace(['%', '_'], ['\%', '\_'], $term);

                $q->where(function ($w) use ($escaped, $term): void {
                    $w->where('name', 'like', "%{$escaped}%")
                        ->orWhere('email', 'like', "%{$escaped}%");

                    // Телефон вводится в любом формате из п. 5.1 — ищем по цифровому отпечатку.
                    $phoneKey = Phone::searchKey($term);

                    if ($phoneKey !== '') {
                        $w->orWhere('phone', 'like', "%{$phoneKey}%");
                    }
                });
            })
            ->when(in_array($request->query('team'), ['in', 'out'], true), function ($q) use ($request): void {
                $request->query('team') === 'in'
                    ? $q->whereHas('memberships', fn ($m) => $m->active())
                    : $q->whereDoesntHave('memberships', fn ($m) => $m->active());
            })
            ->when(in_array($request->query('blocked'), ['0', '1'], true), fn ($q) => $q->where('is_blocked', $request->boolean('blocked')))
            ->when(in_array($request->query('sort'), ['name', 'created_at'], true), function ($q) use ($request): void {
                $direction = $request->query('dir') === 'desc' ? 'desc' : 'asc';
                $q->orderBy($request->query('sort'), $direction)->orderBy('id', $direction);
            }, fn ($q) => $q->orderBy('created_at')->orderBy('id'));
    }
}
