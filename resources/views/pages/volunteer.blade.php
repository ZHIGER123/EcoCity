@extends('layouts.app')

@section('title', 'Как стать волонтёром — EcoCity')

@php
    $metaDescription = __('meta.volunteer.description');
    $canonical = url('/volunteer');
@endphp

@section('content')
    <h1>Как стать волонтёром</h1>

    {{-- Инструкция из 5 шагов (п. 4.4) --}}
    <section class="home-section" aria-labelledby="steps-heading">
        <h2 id="steps-heading">Пять шагов до первого мероприятия</h2>
        <ol class="volunteer-steps">
            <li>Ознакомьтесь с деятельностью EcoCity.</li>
            <li>Подайте предварительную заявку на вступление в сообщество волонтёров
                (или сразу зарегистрируйтесь на платформе).</li>
            <li>Создайте команду или присоединитесь к существующей.</li>
            <li>Выберите подходящее экологическое мероприятие.</li>
            <li>Примите участие в мероприятии в составе команды.</li>
        </ol>
    </section>

    @auth
        {{-- Авторизованному вместо формы — сообщение и ссылка на /teams (п. 4.4) --}}
        <section class="home-section">
            <p class="form-success" role="status">
                Вы уже участник сообщества EcoCity. Заявка не требуется — выбирайте команду
                и мероприятия.
            </p>
            <p><a class="button button-primary" href="{{ route('teams.index') }}">Перейти к командам</a></p>
        </section>
    @else
        <section class="home-section" aria-labelledby="form-heading">
            <h2 id="form-heading">Предварительная заявка</h2>

            <form method="POST" action="{{ route('volunteer.submit') }}" class="volunteer-form">
                @csrf

                {{-- Honeypot-ловушка: скрыта от людей через CSS, боты заполняют её (п. 4.4) --}}
                <div class="honeypot" aria-hidden="true">
                    <label for="website">Сайт</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-field">
                    <label for="v-name">Имя и фамилия</label>
                    <input id="v-name" name="name" type="text" required minlength="2" maxlength="100"
                        value="{{ old('name') }}"
                        aria-describedby="v-name-error">
                    @error('name') <p class="field-error" id="v-name-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-field">
                    <label for="v-email">Электронная почта</label>
                    <input id="v-email" name="email" type="email" required maxlength="255"
                        value="{{ old('email') }}" aria-describedby="v-email-error">
                    @error('email') <p class="field-error" id="v-email-error">{{ $message }}</p> @enderror
                    @error('email')
                        <p><a href="{{ route('login') }}">Перейти на страницу входа</a></p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="v-phone">Номер телефона</label>
                    <input id="v-phone" name="phone" type="tel" required
                        placeholder="+7 (701) 123-45-67"
                        value="{{ old('phone') }}" aria-describedby="v-phone-error">
                    @error('phone') <p class="field-error" id="v-phone-error">{{ $message }}</p> @enderror
                </div>

                <fieldset class="form-field">
                    <legend>Формат участия</legend>
                    <div class="radio-option">
                        <input id="v-format-individual" name="participation_format" type="radio"
                            value="individual" @checked(old('participation_format', 'individual') === 'individual')>
                        <label for="v-format-individual">Индивидуальное участие</label>
                    </div>
                    <div class="radio-option">
                        <input id="v-format-team" name="participation_format" type="radio"
                            value="team" @checked(old('participation_format') === 'team')>
                        <label for="v-format-team">Участие в составе команды</label>
                    </div>
                    @error('participation_format') <p class="field-error">{{ $message }}</p> @enderror
                </fieldset>

                <div class="form-field">
                    <label for="v-team">Название команды</label>
                    <p class="field-hint" id="v-team-hint">Только для формата «Участие в составе команды».</p>
                    <input id="v-team" name="team_name" type="text" maxlength="50"
                        value="{{ old('team_name') }}" aria-describedby="v-team-hint v-team-error">
                    @error('team_name') <p class="field-error" id="v-team-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-field">
                    <label for="v-direction">Предпочтительное направление</label>
                    <select id="v-direction" name="activity_direction_id" required aria-describedby="v-direction-error">
                        <option value="">Выберите направление</option>
                        @foreach($directions as $direction)
                            <option value="{{ $direction->id }}" @selected(old('activity_direction_id') == $direction->id)>
                                {{ $direction->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('activity_direction_id') <p class="field-error" id="v-direction-error">{{ $message }}</p> @enderror
                </div>

                <fieldset class="form-field">
                    <legend>Удобное время для участия</legend>
                    @foreach($availableTimeOptions as $value => $label)
                        <div class="checkbox-option">
                            <input id="v-time-{{ $value }}" name="available_time[]" type="checkbox"
                                value="{{ $value }}" @in_array($value, old('available_time', []))
                                aria-describedby="v-time-error">
                            <label for="v-time-{{ $value }}">{{ $label }}</label>
                        </div>
                    @endforeach
                    @error('available_time') <p class="field-error" id="v-time-error">{{ $message }}</p> @enderror
                </fieldset>

                <div class="form-field">
                    <label for="v-comment">Комментарий</label>
                    <textarea id="v-comment" name="comment" rows="4" maxlength="1000">{{ old('comment') }}</textarea>
                    @error('comment') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-field checkbox-option">
                    <input id="v-consent" name="consent" type="checkbox" value="1" required
                        aria-describedby="v-consent-error">
                    <label for="v-consent">Согласен на обработку персональных данных</label>
                    @error('consent') <p class="field-error" id="v-consent-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="button button-primary">Отправить заявку</button>
            </form>
        </section>
    @endauth
@endsection
