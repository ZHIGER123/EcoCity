@extends('layouts.app')

@section('title', $event->title . ' — EcoCity')

@section('content')
    <article class="event-page">
        @if($event->fullImageUrl() !== null)
            <img class="event-page-image" src="{{ $event->fullImageUrl() }}"
                 alt="Изображение мероприятия «{{ $event->title }}»">
        @endif

        <p class="badge badge-status badge-{{ $event->status->value }}">{{ $event->status->label() }}</p>
        <h1>{{ $event->title }}</h1>

        @if(session('success'))
            <p class="form-success" role="status">{{ session('success') }}</p>
        @endif
        @if($errors->any())
            <div class="form-error" role="alert">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <dl class="event-facts">
            <div>
                <dt>Направление</dt>
                <dd>{{ $event->direction?->name }}</dd>
            </div>
            <div>
                <dt>Дата и время</dt>
                <dd>{{ \App\Support\Format::datetime($event->starts_at) }} — {{ \App\Support\Format::datetime($event->ends_at) }}</dd>
            </div>
            <div>
                <dt>Продолжительность</dt>
                <dd>{{ (int) $event->starts_at->diffInHours($event->ends_at) }} ч {{ $event->starts_at->diffInMinutes($event->ends_at) % 60 }} мин</dd>
            </div>
            <div>
                <dt>Адрес</dt>
                <dd>{{ $event->address }}</dd>
            </div>
            <div>
                <dt>Регистрация</dt>
                <dd>{{ \App\Support\Format::datetime($event->registration_starts_at) }} — {{ \App\Support\Format::datetime($event->registration_ends_at) }}</dd>
            </div>
            <div>
                <dt>Места</dt>
                <dd>занято {{ $takenSeats }} из {{ $event->max_participants }}, свободно {{ $event->freeSeats($takenSeats) }}</dd>
            </div>
            <div>
                <dt>Лист ожидания</dt>
                <dd>{{ $waitlistCount }}</dd>
            </div>
        </dl>

        @if($event->status === \App\Enums\EventStatus::Cancelled)
            <div class="event-cancel-reason" role="alert">
                <h2>Причина отмены</h2>
                <p>{{ $event->cancel_reason }}</p>
            </div>
        @endif

        <h2>Описание</h2>
        <p class="event-description">{{ $event->description }}</p>

        {{-- Действия по состоянию (п. 7.4) --}}

        @guest
            <p class="event-action">
                Чтобы зарегистрировать команду на мероприятие,
                <a href="{{ route('login') }}">войдите</a> или
                <a href="{{ route('register') }}">зарегистрируйтесь</a>.
            </p>
        @endguest

        @if($event->status === \App\Enums\EventStatus::RegistrationOpen && now()->lt($event->registration_starts_at))
            <p class="event-action" role="status">
                Регистрация начнётся {{ \App\Support\Format::datetime($event->registration_starts_at) }}.
            </p>
        @endif

        @auth
            @if($myTeamRegistration !== null)
                <p class="event-action">
                    Ваша команда — статус регистрации: <strong>{{ $myTeamRegistration->status->label() }}</strong>

                    @if($myTeamRegistration->status === \App\Enums\RegistrationStatus::Waitlist)
                        — позиция в листе ожидания: {{ $waitlistPosition }} (п. 8.3).
                    @endif
                </p>

                @if($isCaptainOfTeam && $myTeamRegistration->status->isActive())
                    {{-- Отмена капитаном — пока регистрация открыта (п. 8.1) --}}
                    <form method="POST" action="{{ route('events.registrations.cancel', [$event, $myTeamRegistration]) }}" class="inline-form">
                        @csrf
                        <button type="submit">Отменить регистрацию</button>
                    </form>
                @endif
            @elseif($isCaptainOfTeam && $event->status === \App\Enums\EventStatus::RegistrationOpen
                    && now()->betweenIncluded($event->registration_starts_at, $event->registration_ends_at))
                <p class="event-action">
                    Команда «{{ $captainTeam->name }}» — участников: {{ $captainTeam->activeMemberships()->count() }}.
                </p>

                <form method="POST" action="{{ route('events.registrations.store', $event) }}" class="inline-form">
                    @csrf
                    <button type="submit">Зарегистрировать команду</button>
                </form>

                {{-- Мест недостаточно для всего состава — предложение листа ожидания (п. 8.1) --}}
                @if($captainTeam->activeMemberships()->count() > $event->freeSeats($takenSeats))
                    <form method="POST" action="{{ route('events.waitlist.join', $event) }}" class="inline-form">
                        @csrf
                        <button type="submit">Встать в лист ожидания</button>
                    </form>
                @endif
            @endif
        @endauth

        {{-- --- Административная панель (п. 7.4) --- --}}
        @if(auth()->user()?->isAdmin())
            <section class="event-admin">
                <h2>Управление мероприятием</h2>

                <p>
                    <a class="button" href="{{ route('events.edit', $event) }}">Редактировать</a>
                </p>

                @if($event->status === \App\Enums\EventStatus::Draft)
                    <form method="POST" action="{{ route('events.destroy', $event) }}" class="inline-form">
                        @csrf
                        <button type="submit">Удалить мероприятие</button>
                    </form>
                @endif

                {{-- Форма смены статуса: только допустимые переходы (п. 7.5) --}}
                <h3>Смена статуса</h3>
                <form method="POST" action="{{ route('events.status', $event) }}" class="form">
                    @csrf
                    <div class="form-field">
                        <label for="status">Новый статус</label>
                        <select id="status" name="status" required>
                            @foreach($event->status->allowedTransitions() as $to)
                                <option value="{{ $to->value }}">{{ $to->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="cancel_reason">Причина отмены (для статуса «Отменено»)</label>
                        <textarea id="cancel_reason" name="cancel_reason" rows="3" maxlength="1000">{{ old('cancel_reason') }}</textarea>
                    </div>

                    <div class="form-field">
                        <label for="comment">Комментарий к смене статуса</label>
                        <input id="comment" name="comment" type="text" maxlength="500" value="{{ old('comment') }}">
                    </div>

                    <button type="submit">Сменить статус</button>
                </form>

                {{-- Таблица всех регистраций с составами --}}
                <h3>Регистрации</h3>
                @if($registrations->isEmpty())
                    <p>Регистраций пока нет.</p>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th scope="col">Команда</th>
                                <th scope="col">Статус</th>
                                <th scope="col">Участников</th>
                                <th scope="col">Состав</th>
                                <th scope="col">Действия</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($registrations as $registration)
                                <tr>
                                    <td>{{ $registration->team?->name }}</td>
                                    <td>{{ $registration->status->label() }}</td>
                                    <td>{{ $registration->team_size }}</td>
                                    <td>{{ $registration->participants->pluck('user.name')->implode(', ') }}</td>
                                    <td>
                                        @if($registration->status->isActive())
                                            <form method="POST"
                                                  action="{{ route('events.registrations.exclude', [$event, $registration]) }}"
                                                  class="inline-form exclude-form">
                                                @csrf
                                                <label class="visually-hidden"
                                                       for="reason-{{ $registration->id }}">Причина исключения</label>
                                                <input id="reason-{{ $registration->id }}" name="reason"
                                                       type="text" required minlength="10" maxlength="1000"
                                                       placeholder="Причина исключения (минимум 10 символов)">
                                                <button type="submit">Исключить</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- История смены статусов --}}
                <h3>История статусов</h3>
                @if($event->statusHistory->isEmpty())
                    <p>Мероприятие создано в текущем статусе; история смен пуста.</p>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th scope="col">Когда</th>
                                <th scope="col">Кто</th>
                                <th scope="col">Из статуса</th>
                                <th scope="col">В статус</th>
                                <th scope="col">Комментарий</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($event->statusHistory as $record)
                                <tr>
                                    <td>{{ \App\Support\Format::datetime($record->created_at) }}</td>
                                    <td>{{ $record->is_system ? 'Система' : $record->changer?->name }}</td>
                                    <td>{{ $record->from_status?->label() }}</td>
                                    <td>{{ $record->to_status->label() }}</td>
                                    <td>{{ $record->comment }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- Отметка присутствия для «Завершено» (п. 8.6) --}}
                @if($event->status === \App\Enums\EventStatus::Completed)
                    <h3>Отметка присутствия</h3>
                    @if($confirmed->flatMap->participants->isEmpty())
                        <p>Снимок состава пуст.</p>
                    @else
                        <form method="POST" action="{{ route('events.attendance', $event) }}" class="form">
                            @csrf
                            @foreach($confirmed as $registration)
                                <fieldset class="attendance-group">
                                    <legend>{{ $registration->team?->name }}</legend>
                                    @foreach($registration->participants as $participant)
                                        <div class="form-field">
                                            <input id="present-{{ $participant->id }}" name="present[]"
                                                   type="checkbox" value="{{ $participant->id }}"
                                                   @checked($participant->attendanceMark?->present)>
                                            <label for="present-{{ $participant->id }}">
                                                {{ $participant->user?->name }}
                                            </label>
                                        </div>
                                    @endforeach
                                </fieldset>
                            @endforeach
                            <button type="submit">Сохранить отметки</button>
                        </form>
                    @endif
                @endif
            </section>
        @endif
    </article>
@endsection
