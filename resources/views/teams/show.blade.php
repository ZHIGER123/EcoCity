@extends('layouts.app')

@section('title', $team->name.' — EcoCity')

@section('content')
    <h1>{{ $team->name }} @if($team->is_dissolved)<span class="badge">Расформирована</span>@endif</h1>

    @if(session('success'))
        <p class="form-success">{{ session('success') }}</p>
    @endif
    @if(session('error'))
        <p class="form-error">{{ session('error') }}</p>
    @endif

    <section>
        <h2>О команде</h2>
        <p>{{ $team->description ?? 'Описание не заполнено.' }}</p>
        <p>Капитан: <strong>{{ $team->captain?->name ?? '—' }}</strong></p>

        @if($canEdit)
            <a class="button" href="{{ route('teams.edit', $team) }}">Редактировать</a>
        @endif
    </section>

    @if(! auth()->user()->activeTeam && ! $team->is_dissolved)
        <section>
            <h2>Вступление</h2>
            @if($myJoinRequest)
                <p>Ваша заявка на рассмотрении.</p>
                <form method="POST" action="{{ route('join-requests.withdraw', $myJoinRequest) }}">
                    @csrf
                    <button type="submit">Отозвать заявку</button>
                </form>
            @else
                <form method="POST" action="{{ route('teams.join-requests.store', $team) }}">
                    @csrf
                    <button type="submit">Подать заявку</button>
                </form>
            @endif
        </section>
    @endif

    <section>
        <h2>Состав ({{ $membersCount }} из {{ $membersLimit }})</h2>
        @if($members->isEmpty())
            <p>В команде нет участников.</p>
        @else
            <div class="table-wrap">
            <table>
                <caption class="visually-hidden">Состав команды</caption>
                <thead>
                    <tr>
                        <th scope="col">Имя</th>
                        <th scope="col">Роль</th>
                        <th scope="col">Дата вступления</th>
                        @if($canManage)
                            <th scope="col">Действия</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($members as $membership)
                        <tr>
                            <td>{{ $membership->user?->name ?? '—' }}</td>
                            <td>{{ $membership->user?->id === $team->captain_id ? 'Капитан' : 'Участник' }}</td>
                            <td>{{ $membership->joined_at->timezone(config('app.display_timezone', 'Asia/Almaty'))->format('d.m.Y H:i') }}</td>
                            @if($canManage)
                                <td>
                                    @if($membership->user?->id !== $team->captain_id)
                                        <form method="POST" action="{{ route('teams.members.remove', [$team, $membership->user]) }}">
                                            @csrf
                                            <button type="submit">Исключить</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>

    @if($canManage)
        <section>
            <h2>Управление</h2>

            <h3>Заявки на вступление</h3>
            @if($pendingRequests->isEmpty())
                <p>Новых заявок нет.</p>
            @else
                <ul>
                    @foreach($pendingRequests as $joinRequest)
                        <li>
                            {{ $joinRequest->user?->name ?? '—' }} — {{ $joinRequest->created_at->format('d.m.Y H:i') }}
                            <form method="POST" action="{{ route('join-requests.approve', $joinRequest) }}" class="inline-form">
                                @csrf
                                <button type="submit">Одобрить</button>
                            </form>
                            <form method="POST" action="{{ route('join-requests.reject', $joinRequest) }}" class="inline-form">
                                @csrf
                                <input type="text" name="comment" placeholder="Комментарий (необязательно)" maxlength="500">
                                <button type="submit">Отклонить</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif

            <h3>Передать капитанство</h3>
            <form method="POST" action="{{ route('teams.transfer-captaincy', $team) }}" class="form">
                @csrf
                <div class="form-field">
                    <label for="user_id">Новый капитан</label>
                    <select id="user_id" name="user_id" required>
                        @foreach($members->filter(fn ($m) => $m->user_id !== $team->captain_id) as $membership)
                            <option value="{{ $membership->user?->id }}">{{ $membership->user?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-field">
                    <label for="password">Текущий пароль</label>
                    <input id="password" name="password" type="password" required>
                </div>
                <button type="submit">Передать капитанство</button>
            </form>

            <h3>Приглашения</h3>
            <p><a class="button" href="{{ route('teams.invites.index', $team) }}">Управлять приглашениями</a></p>
        </section>
    @endif

    <section>
        <h2>Регистрации на мероприятия</h2>
        @if($registrations->isEmpty())
            <p>Команда пока не зарегистрирована на мероприятия.</p>
        @else
            <div class="table-wrap">
            <table>
                <caption class="visually-hidden">Регистрации команды</caption>
                <thead>
                    <tr>
                        <th scope="col">Мероприятие</th>
                        <th scope="col">Статус регистрации</th>
                        <th scope="col">Дата мероприятия</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($registrations as $registration)
                        <tr>
                            <td><a href="/events/{{ $registration->event?->id }}">{{ $registration->event?->title ?? '—' }}</a></td>
                            <td>{{ $registration->status->label() }}</td>
                            <td>{{ $registration->event?->starts_at?->timezone(config('app.display_timezone', 'Asia/Almaty'))->format('d.m.Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>

    @if($isAdmin)
        <section>
            <h2>История членства</h2>
            @if($membershipHistory->isEmpty())
                <p>История пуста.</p>
            @else
                <div class="table-wrap">
            <table>
                    <caption class="visually-hidden">История членства</caption>
                    <thead>
                        <tr>
                            <th scope="col">Участник</th>
                            <th scope="col">Вступил</th>
                            <th scope="col">Вышел</th>
                            <th scope="col">Причина</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($membershipHistory as $membership)
                            <tr>
                                <td>{{ $membership->user?->name ?? '—' }}</td>
                                <td>{{ $membership->joined_at->timezone(config('app.display_timezone', 'Asia/Almaty'))->format('d.m.Y H:i') }}</td>
                                <td>{{ $membership->left_at?->timezone(config('app.display_timezone', 'Asia/Almaty'))->format('d.m.Y H:i') ?? '—' }}</td>
                                <td>{{ $membership->leave_reason?->label() ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
        </div>
            @endif
        </section>
    @endif

    @if(auth()->user()->activeTeam?->id === $team->id && ! $team->is_dissolved)
        <section>
            <h2>Покинуть команду</h2>
            <form method="POST" action="{{ route('teams.leave', $team) }}">
                @csrf
                <button type="submit">Покинуть команду</button>
            </form>
        </section>
    @endif
@endsection
