@extends('layouts.app')

@section('title', 'Пользователи — EcoCity')

@section('content')
    <h1>Пользователи</h1>

    <form method="GET" action="{{ route('admin.users.index') }}" class="filter-bar">
        <div class="form-field">
            <label for="search">Поиск: имя, email или телефон</label>
            <input id="search" name="search" type="search" value="{{ $search }}">
        </div>

        <div class="form-field">
            <label for="team">Команда</label>
            <select id="team" name="team">
                <option value="">Все</option>
                <option value="in" @selected($teamFilter === 'in')>В команде</option>
                <option value="out" @selected($teamFilter === 'out')>Без команды</option>
            </select>
        </div>

        <div class="form-field">
            <label for="blocked">Статус</label>
            <select id="blocked" name="blocked">
                <option value="">Все</option>
                <option value="0" @selected($blockedFilter === '0')>Активен</option>
                <option value="1" @selected($blockedFilter === '1')>Заблокирован</option>
            </select>
        </div>

        <div class="form-field">
            <label for="sort">Сортировка</label>
            <select id="sort" name="sort">
                <option value="" @selected($sort === '')>Дата регистрации</option>
                <option value="name" @selected($sort === 'name')>Имя</option>
                <option value="created_at" @selected($sort === 'created_at')>Дата регистрации</option>
            </select>
        </div>

        <div class="form-field">
            <label for="dir">Направление</label>
            <select id="dir" name="dir">
                <option value="asc" @selected($dir !== 'desc')>По возрастанию</option>
                <option value="desc" @selected($dir === 'desc')>По убыванию</option>
            </select>
        </div>

        <button type="submit">Применить</button>
        <a class="button" href="{{ route('admin.users.export') }}">Экспорт в CSV</a>
    </form>

    @if(session('error'))
        <p class="form-error" role="alert">{{ session('error') }}</p>
    @endif

    @if(session('success'))
        <p class="form-success" role="status">{{ session('success') }}</p>
    @endif

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Имя</th>
                <th>Телефон</th>
                <th>Email</th>
                <th>Команда</th>
                <th>Статус</th>
                <th>Дата регистрации</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            @forelse($users as $row)
                <tr>
                    <td>{{ $row->name }}</td>
                    <td>{{ \App\Support\Phone::format($row->phone) }}</td>
                    <td>{{ $row->email }}</td>
                    <td>
                        @if($row->activeTeam)
                            {{ $row->activeTeam->name }}
                        @elseif($row->captainedTeams->isNotEmpty())
                            {{ $row->captainedTeams->first()->name }} <span class="badge">Капитан</span>
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        @if($row->is_blocked)
                            Заблокирован@unless(empty($row->block_reason)) ({{ $row->block_reason }}) @endunless
                        @else
                            Активен
                        @endif
                    </td>
                    <td>{{ $row->created_at->format('d.m.Y H:i') }}</td>
                    <td>
                        @if($row->is_blocked)
                            <form method="POST" action="{{ route('admin.users.unblock', $row) }}" class="inline-form">
                                @csrf
                                <button type="submit">Разблокировать</button>
                            </form>
                        @else
                            <details class="reject-form">
                                <summary>Заблокировать</summary>
                                <form method="POST" action="{{ route('admin.users.block', $row) }}">
                                    @csrf
                                    <label for="block-reason-{{ $row->id }}">Причина блокировки</label>
                                    <textarea id="block-reason-{{ $row->id }}" name="reason" required
                                              minlength="10" maxlength="500"
                                              aria-describedby="block-reason-error-{{ $row->id }}"></textarea>
                                    @error('reason')<p id="block-reason-error-{{ $row->id }}" class="form-error">{{ $message }}</p>@enderror
                                    <button type="submit">Заблокировать</button>
                                </form>
                            </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Пользователей не найдено.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
@endsection
