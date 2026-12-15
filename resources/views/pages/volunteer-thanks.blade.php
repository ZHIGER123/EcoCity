@extends('layouts.app')

@section('title', 'Заявка принята — EcoCity')

@section('content')
    <h1>Заявка принята</h1>

    <p class="form-success" role="status">
        @if($applicationId > 0)
            Спасибо! Ваша заявка волонтёра №{{ $applicationId }} принята и передана
            на рассмотрение администратору. После одобрения на указанный адрес
            электронной почты придёт письмо с временным паролем.
        @else
            Спасибо! Заявка принята.
        @endif
    </p>

    <p><a href="{{ route('home') }}">На главную</a></p>
@endsection
