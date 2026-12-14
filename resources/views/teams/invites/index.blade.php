@extends('layouts.app')

@section('title', 'Приглашения команды «'.$team->name.'» — EcoCity')

@section('content')
    <h1>Приглашения команды «{{ $team->name }}»</h1>

    @if(session('success'))
        <p class="form-success">{{ session('success') }}</p>
    @endif
    @if(session('error'))
        <p class="form-error">{{ session('error') }}</p>
    @endif

    @if(session('invite_token'))
        <section class="form-warning">
            <h2>Новая ссылка-приглашение</h2>
            <p>{{ __('messages.invite_created') }}</p>
            <p><code>{{ url('/invite/'.session('invite_token')) }}</code></p>
        </section>
    @endif

    <p>
        <form method="POST" action="{{ route('teams.invites.store', $team) }}" class="inline-form">
            @csrf
            <button type="submit">Создать приглашение</button>
        </form>
    </p>

    @if($invites->isEmpty())
        <p>Приглашений пока нет.</p>
    @else
        <div class="table-wrap">
            <table>
            <caption class="visually-hidden">Список приглашений</caption>
            <thead>
                <tr>
                    <th scope="col">Создано</th>
                    <th scope="col">Действует до</th>
                    <th scope="col">Использований</th>
                    <th scope="col">Статус</th>
                    <th scope="col">Действия</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invites as $invite)
                    <tr>
                        <td>{{ $invite->created_at->timezone(config('app.display_timezone', 'Asia/Almaty'))->format('d.m.Y H:i') }}</td>
                        <td>{{ $invite->expires_at->timezone(config('app.display_timezone', 'Asia/Almaty'))->format('d.m.Y H:i') }}</td>
                        <td>{{ $invite->used_count }} из {{ $invite->max_uses }}</td>
                        <td>
                            @if($invite->revoked_at !== null)
                                Отозвано
                            @elseif($invite->expires_at->isPast())
                                Просрочено
                            @elseif($invite->used_count >= $invite->max_uses)
                                Исчерпано
                            @else
                                Активно
                            @endif
                        </td>
                        <td>
                            @if($invite->revoked_at === null)
                                <form method="POST" action="{{ route('invites.revoke', $invite) }}" class="inline-form">
                                    @csrf
                                    <button type="submit">Отозвать</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        {{ $invites->links() }}
    @endif

    <p><a class="button" href="{{ route('teams.show', $team) }}">Назад к команде</a></p>
@endsection
