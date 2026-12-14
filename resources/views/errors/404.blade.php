@extends('layouts.app')

@section('title', '404 — Страница не найдена')

@section('content')
    <h1>Страница не найдена</h1>
    <p class="error-code">404</p>
    <p>Запрашиваемая страница не существует или была удалена.</p>
    <p><a href="/">На главную</a></p>
@endsection
