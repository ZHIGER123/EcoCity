@extends('layouts.app')

@section('title', '429 — Слишком много запросов')

@section('content')
    <h1>Слишком много запросов</h1>
    <p class="error-code">429</p>
    <p>Вы отправили слишком много запросов. Подождите немного и повторите попытку.</p>
    <p><a href="/">На главную</a></p>
@endsection
