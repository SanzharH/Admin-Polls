<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="login-wrapper">
    <div class="card">
        <h1>Вход в админ-панель</h1>

        @if ($errors->has('login'))
            <div class="alert alert-error" role="alert">
                @if (session('lockout_seconds'))
                    Слишком много попыток входа. Повторите через
                    <strong id="lockout-seconds" data-seconds="{{ (int) session('lockout_seconds') }}">{{ (int) session('lockout_seconds') }}</strong> сек.
                @else
                    {{ $errors->first('login') }}
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.attempt') }}">
            @csrf
            <div class="form-group">
                <label for="login">Логин</label>
                <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                       @class(['is-invalid' => $errors->has('login')])>
            </div>
            <div class="form-group">
                <label for="password">Пароль</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       @class(['is-invalid' => $errors->has('password')])>
                @error('password')<div class="field-error">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="btn" id="login-submit">Войти</button>
        </form>
    </div>
</div>

<script>
    // Обратный отсчёт до снятия блокировки (сама блокировка проверяется на сервере).
    (function () {
        const counter = document.getElementById('lockout-seconds');
        if (!counter) {
            return;
        }
        const button = document.getElementById('login-submit');
        let seconds = parseInt(counter.dataset.seconds, 10);
        button.disabled = true;
        const timer = setInterval(function () {
            seconds -= 1;
            counter.textContent = Math.max(seconds, 0);
            if (seconds <= 0) {
                clearInterval(timer);
                button.disabled = false;
            }
        }, 1000);
    })();
</script>
</body>
</html>
