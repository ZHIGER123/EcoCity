@extends('layouts.app')

@section('title', 'Отчёт по мероприятию — EcoCity')

@section('content')
    <h1>Отчёт по мероприятию</h1>

    <p>
        <strong>{{ $event->title }}</strong><br>
        Статус: {{ $event->status->label() }} ·
        Направление: {{ $event->direction?->name }} ·
        Проведение: {{ \App\Support\Format::datetime($event->starts_at) }} — {{ \App\Support\Format::datetime($event->ends_at) }}<br>
        Адрес: {{ $event->address }} · Лимит: {{ $event->max_participants }} чел.
    </p>

    <h2>Итоговые показатели</h2>
    <div class="table-wrap">
        <table>
            <tbody>
            <tr><th>Участников в снимке (подтверждённые регистрации)</th><td>{{ $report->snapshot_total }}</td></tr>
            <tr><th>Присутствовали</th><td>{{ $report->present }}</td></tr>
            <tr><th>Отсутствовали</th><td>{{ $report->absent }}</td></tr>
            <tr><th>Без отметки</th><td>{{ $report->unmarked }}</td></tr>
            <tr><th>Заполняемость</th><td>@if($report->fill_percent === null)—@else{{ $report->fill_percent }}%@endif</td></tr>
            </tbody>
        </table>
    </div>

    <p>
        <a class="button" href="{{ route('reports.event.csv', $event) }}">Скачать CSV</a>
    </p>

    <h2>Команды и участники (снимок состава)</h2>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Команда</th>
                <th>Статус регистрации</th>
                <th>Участник</th>
                <th>Телефон</th>
                <th>Присутствовал</th>
            </tr>
            </thead>
            <tbody>
            @forelse($report->registrations as $registration)
                @forelse($registration->participants as $participant)
                    <tr>
                        <td>@if($loop->parent->first){{ $registration->team?->name }}@endif</td>
                        <td>@if($loop->parent->first){{ $registration->status->label() }}@endif</td>
                        <td>{{ $participant->user?->name }}</td>
                        <td>{{ \App\Support\Phone::format($participant->user?->phone) }}</td>
                        <td>
                            @if($participant->attendanceMark === null)
                                —
                            @elseif($participant->attendanceMark->present)
                                Присутствовал
                            @else
                                Отсутствовал
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td>{{ $registration->team?->name }}</td>
                        <td>{{ $registration->status->label() }}</td>
                        <td colspan="3">Снимок состава пуст.</td>
                    </tr>
                @endforelse
            @empty
                <tr><td colspan="5">Регистраций на мероприятие нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <p><a href="{{ route('reports.index') }}">← Ко всем отчётам</a></p>
@endsection
