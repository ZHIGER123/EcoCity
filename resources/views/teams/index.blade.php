@extends('layouts.app')

@section('title', 'Команды — EcoCity')

@section('content')
    <h1>Команды</h1>

    @if(session('success'))
        <p class="form-success" role="status">{{ session('success') }}</p>
    @endif
    @if(session('error'))
        <p class="form-error" role="alert">{{ session('error') }}</p>
    @endif

    <form method="GET" action="{{ route('teams.index') }}" class="filter-bar">
        <div class="form-field">
            <label for="search">Поиск по названию</label>
            <input id="search" name="search" type="search" value="{{ $search }}">
        </div>

        <div class="form-field">
            <label for="free_places">Свободные места</label>
            <select id="free_places" name="free_places">
                <option value="">Все команды</option>
                <option value="1" @selected($freePlaces)>Есть свободные места</option>
            </select>
        </div>

        <div class="form-field">
            <label for="sort">Сортировка</label>
            <select id="sort" name="sort">
                <option value="name" @selected($sort === 'name')>По названию</option>
                <option value="members" @selected($sort === 'members')>По количеству участников</option>
            </select>
        </div>

        <div class="form-field">
            <label for="dir">Направление</label>
            <select id="dir" name="dir">
                <option value="asc" @selected($dir !== 'desc')>По возрастанию</option>
                <option value="desc" @selected($dir === 'desc')>По убыванию</option>
            </select>
        </div>

        @if(auth()->user()?->isAdmin())
            <div class="form-field">
                <label for="with_dissolved">Расформированные</label>
                <select id="with_dissolved" name="with_dissolved">
                    <option value="">Скрыть</option>
                    <option value="1" @selected($withDissolved)>Показать</option>
                </select>
            </div>
        @endif

        <button type="submit">Применить</button>
    </form>

    @if($teams->isEmpty())
        <p>Команды не найдены.</p>
    @else
        <div class="table-wrap">
            <table>
                <caption class="visually-hidden">Список команд</caption>
            <thead>
                <tr>
                    <th scope="col">Название</th>
                    <th scope="col">Капитан</th>
                    <th scope="col">Участников</th>
                    <th scope="col">Мероприятий</th>
                </tr>
            </thead>
            <tbody>
                @foreach($teams as $team)
                    <tr>
                        <td><a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a></td>
                        <td>{{ $team->captain?->name ?? '—' }}</td>
                        <td>{{ $team->members_count }}</td>
                        <td>{{ $team->confirmed_registrations_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        {{ $teams->links() }}
    @endif
@endsection
