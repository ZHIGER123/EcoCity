@extends('layouts.app')

@section('title', 'Журнал аудита — EcoCity')

@section('content')
    <h1>Журнал аудита</h1>

    <form method="GET" action="{{ route('audit.index') }}" class="filter-panel">
        <div class="filter-field">
            <label for="audit-user">Пользователь</label>
            <input type="text" id="audit-user" name="user" value="{{ $filters['user'] }}" placeholder="Имя или email">
        </div>
        <div class="filter-field">
            <label for="audit-object">Объект</label>
            <select id="audit-object" name="object">
                @foreach($objectTypes as $value => $label)
                    <option value="{{ $value }}" @selected($filters['object'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label for="audit-action">Действие</label>
            <input type="text" id="audit-action" name="action" value="{{ $filters['action'] }}" placeholder="Например: status_changed">
        </div>
        <div class="filter-field">
            <label for="audit-from">Период с</label>
            <input type="date" id="audit-from" name="from" value="{{ $filters['from'] }}">
        </div>
        <div class="filter-field">
            <label for="audit-to">по</label>
            <input type="date" id="audit-to" name="to" value="{{ $filters['to'] }}">
        </div>
        <button type="submit">Применить</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Время</th>
                <th>Пользователь</th>
                <th>Действие</th>
                <th>Объект</th>
                <th>Изменения (old → new)</th>
                <th>IP</th>
            </tr>
            </thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ \App\Support\Format::datetime($log->created_at) }}</td>
                    <td>{{ $log->actor_name }}</td>
                    <td>{{ $log->action }}</td>
                    <td>{{ $log->object_type }}{{ $log->object_id !== null ? ' #'.$log->object_id : '' }}</td>
                    <td class="audit-diff">
                        @if($log->old_values !== null || $log->new_values !== null)
                            <code>{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</code>
                            →
                            <code>{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code>
                        @endif
                    </td>
                    <td>{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Записей нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
@endsection
