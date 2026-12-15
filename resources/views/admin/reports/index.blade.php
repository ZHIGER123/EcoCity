@extends('layouts.app')

@section('title', 'Отчёты — EcoCity')

@section('content')
    <h1>Отчёты</h1>

    <form method="GET" action="{{ route('reports.index') }}" class="filter-panel">
        <div class="filter-field">
            <label for="reports-from">Период с</label>
            <input type="date" id="reports-from" name="from" value="{{ $filters['from'] }}">
        </div>
        <div class="filter-field">
            <label for="reports-to">по</label>
            <input type="date" id="reports-to" name="to" value="{{ $filters['to'] }}">
        </div>
        <button type="submit">Применить</button>
        <a href="{{ route('reports.index') }}">Сбросить</a>
    </form>

    <h2>Сводный отчёт по направлениям</h2>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th rowspan="2">Направление</th>
                <th rowspan="2">Мероприятий</th>
                <th colspan="{{ count($statuses) }}">Мероприятий по статусам</th>
                <th rowspan="2">Уникальных команд</th>
                <th rowspan="2">Уникальных участников</th>
                <th rowspan="2">Средняя заполняемость</th>
                <th rowspan="2">Присутствие</th>
            </tr>
            <tr>
                @foreach($statuses as $statusLabel)
                    <th>{{ $statusLabel }}</th>
                @endforeach
            </tr>
            </thead>
            <tbody>
            @forelse($summary as $row)
                <tr>
                    <td>{{ $row->direction->name }}</td>
                    <td>{{ $row->events_total }}</td>
                    @foreach($statuses as $statusValue => $statusLabel)
                        <td>{{ $row->events_by_status[$statusValue] ?? 0 }}</td>
                    @endforeach
                    <td>{{ $row->unique_teams }}</td>
                    <td>{{ $row->unique_participants }}</td>
                    <td>@if($row->avg_fill_percent === null)—@else{{ $row->avg_fill_percent }}%@endif</td>
                    <td>
                        @if($row->attendance_percent === null)
                            —
                        @else
                            {{ $row->attendance_percent }}%
                            ({{ $row->attendance_present }} из {{ $row->attendance_marks_total }})
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ 6 + count($statuses) }}">Справочник направлений пуст.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <p>Заполняемость считается по не отменённым опубликованным мероприятиям (занятые места / лимит);
        присутствие — по отметкам на завершённых мероприятиях.</p>

    <h2>Топ-{{ (int) config('ecocity.reports_top_count', 10) }} волонтёров по посещениям</h2>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Место</th>
                <th>Волонтёр</th>
                <th>Посещено мероприятий</th>
            </tr>
            </thead>
            <tbody>
            @forelse($top as $index => $volunteer)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $volunteer->name }}</td>
                    <td>{{ $volunteer->attended_events }}</td>
                </tr>
            @empty
                <tr><td colspan="3">За выбранный период посещений нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
