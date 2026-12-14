@extends('layouts.app')

@section('title', 'Заявки волонтёров — EcoCity')

@section('content')
    <h1>Заявки волонтёров</h1>

    <form method="GET" action="{{ route('admin.applications.index') }}" class="filter-bar">
        <div class="form-field">
            <label for="status">Статус</label>
            <select id="status" name="status">
                <option value="" @selected($currentStatus === null)>На рассмотрении</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected($currentStatus === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="search">Поиск по имени и email</label>
            <input id="search" name="search" type="search" value="{{ $search }}">
        </div>

        <button type="submit">Применить</button>
    </form>

    @if(session('error'))
        <p class="form-error" role="alert">{{ session('error') }}</p>
    @endif

    @if(session('success'))
        <p class="form-success" role="status">{{ session('success') }}</p>
    @endif

    @if(session('warnings'))
        @foreach(session('warnings') as $warning)
            <p class="form-warning" role="alert">{{ $warning }}</p>
        @endforeach
    @endif

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>№</th>
                <th>Имя</th>
                <th>Email</th>
                <th>Телефон</th>
                <th>Формат участия</th>
                <th>Команда</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            @forelse($applications as $application)
                <tr>
                    <td>{{ $application->id }}</td>
                    <td>{{ $application->name }}</td>
                    <td>{{ $application->email }}</td>
                    <td>{{ \App\Support\Phone::format($application->phone) }}</td>
                    <td>{{ $application->participation_format->label() }}</td>
                    <td>{{ $application->team_name ?? '—' }}</td>
                    <td>{{ $application->status->label() }}</td>
                    <td>
                        @if($application->status === \App\Enums\VolunteerApplicationStatus::Pending)
                            <form method="POST" action="{{ route('admin.applications.approve', $application) }}" class="inline-form">
                                @csrf
                                <button type="submit">Одобрить</button>
                            </form>
                            <details class="reject-form">
                                <summary>Отклонить</summary>
                                <form method="POST" action="{{ route('admin.applications.reject', $application) }}">
                                    @csrf
                                    <label for="reason-{{ $application->id }}">Причина отклонения</label>
                                    <textarea id="reason-{{ $application->id }}" name="reason" required
                                              minlength="10" maxlength="1000"
                                              aria-describedby="reason-error-{{ $application->id }}"></textarea>
                                    @error('reason')<p id="reason-error-{{ $application->id }}" class="form-error">{{ $message }}</p>@enderror
                                    <button type="submit">Отклонить</button>
                                </form>
                            </details>
                        @else
                            @if($application->decision_comment)
                                <p class="form-hint">{{ $application->decision_comment }}</p>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">Заявок по заданным фильтрам нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $applications->links() }}
@endsection
