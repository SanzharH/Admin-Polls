<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Доступ запрещён</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="login-wrapper">
    <div class="card">
        <h1>403 — доступ запрещён</h1>
        <p>{{ $exception->getMessage() ?: 'У вас нет прав на это действие.' }}</p>
        <a href="{{ url()->previous() }}">Вернуться назад</a>
    </div>
</div>
</body>
</html>
