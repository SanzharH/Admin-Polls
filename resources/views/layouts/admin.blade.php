<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Админ-панель') — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('admin.dashboard') }}">Admin Polls</a>
    <nav>
        <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Главная</a>
        @can('viewAny', App\Models\Poll::class)
            <a href="{{ route('admin.polls.index') }}" @class(['active' => request()->routeIs('admin.polls.*')])>Опросы</a>
        @endcan
        @can('viewAny', App\Models\Category::class)
            <a href="{{ route('admin.categories.index') }}" @class(['active' => request()->routeIs('admin.categories.*')])>Категории</a>
        @endcan
        @can('viewAny', App\Models\ApiToken::class)
            <a href="{{ route('admin.api-tokens.index') }}" @class(['active' => request()->routeIs('admin.api-tokens.*')])>API-токены</a>
        @endcan
        @can('viewAny', App\Models\AuditLog::class)
            <a href="{{ route('admin.audit.index') }}" @class(['active' => request()->routeIs('admin.audit.*')])>Журнал</a>
        @endcan
    </nav>
    <div class="user">
        <span>{{ auth()->user()->login }} ({{ auth()->user()->role->label() }})</span>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="btn-link">Выйти</button>
        </form>
    </div>
</header>

<main class="container">
    @include('partials.flash')
    @yield('content')
</main>

@stack('scripts')
</body>
</html>
