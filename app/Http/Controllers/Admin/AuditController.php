<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Журнал аудита (п. 9.3): только чтение для администратора.
 * Фильтры: пользователь, объект, действие, период. Пагинация 25.
 * Правка и удаление записей не предусмотрены.
 */
class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()
            ->with('actor:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        // Фильтр по пользователю: по имени или подстроке email.
        if ($search = trim((string) $request->query('user', ''))) {
            $escaped = str_replace(['%', '_'], ['\%', '\_'], $search);

            $query->where(function ($q) use ($escaped): void {
                $q->where('actor_name', 'like', "%{$escaped}%")
                    ->orWhereHas('actor', fn ($u) => $u
                        ->where('name', 'like', "%{$escaped}%")
                        ->orWhere('email', 'like', "%{$escaped}%"));
            });
        }

        // Тип объекта — из белого списка, некорректное значение не применяется.
        $objectType = (string) $request->query('object', '');
        $objectTypes = ['user', 'team', 'event', 'event_registration', 'volunteer_application'];

        if (in_array($objectType, $objectTypes, true)) {
            $query->where('object_type', $objectType);
        }

        $action = trim((string) $request->query('action', ''));

        if ($action !== '') {
            $query->where('action', 'like', "%{$action}%");
        }

        // Период: от/до (дата).
        if (($from = $request->query('from', '')) !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $from)) {
            $query->where('created_at', '>=', $from.' 00:00:00');
        }

        if (($to = $request->query('to', '')) !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $to)) {
            $query->where('created_at', '<=', $to.' 23:59:59');
        }

        return view('admin.audit.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'filters' => [
                'user' => $search,
                'object' => $objectType,
                'action' => $action,
                'from' => (string) $request->query('from', ''),
                'to' => (string) $request->query('to', ''),
            ],
            'objectTypes' => [
                '' => 'Все объекты',
                'user' => 'Пользователи',
                'team' => 'Команды',
                'event' => 'Мероприятия',
                'event_registration' => 'Регистрации',
                'volunteer_application' => 'Заявки волонтёров',
            ],
        ]);
    }
}
