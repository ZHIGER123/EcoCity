@extends('layouts.app')

@section('title', 'Уведомления — EcoCity')

@section('content')
    <h1>Уведомления</h1>

    @if($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.mark-all') }}" class="inline-form">
            @csrf
            <button type="submit">Отметить все прочитанными ({{ $unreadCount }})</button>
        </form>
    @endif

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Уведомление</th>
                <th>Дата</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            @forelse($notifications as $notification)
                <tr @class(['unread-row' => $notification->unread()])>
                    <td>{{ $notification->data['message'] ?? '' }}</td>
                    <td>{{ \App\Support\Format::datetime($notification->created_at) }}</td>
                    <td>
                        @if($notification->unread())
                            <span class="badge">Непрочитано</span>
                        @else
                            Прочитано
                        @endif
                    </td>
                    <td>
                        @if($notification->unread())
                            <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline-form">
                                @csrf
                                <button type="submit">Отметить прочитанным</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Уведомлений нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $notifications->links() }}
@endsection
