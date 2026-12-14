@extends('layouts.admin')

@section('title', 'Главная')

@section('content')
    <h1>Админ-панель</h1>
    <div class="card">
        <p>Вы вошли как <strong>{{ auth()->user()->login }}</strong> — {{ auth()->user()->role->label() }}.</p>
        @if (auth()->user()->isAnalyst())
            <p class="muted">Роль «Аналитик»: доступен только просмотр опросов, ответов, статистики, журнала и экспорт CSV.</p>
        @endif
    </div>
@endsection
