@extends('layouts.admin')

@section('title', 'API-токены')

@section('content')
    <div class="page-header">
        <h1>API-токены</h1>
    </div>
    <p class="muted">
        Токен даёт доступ к статистике опросов: <code>GET {{ url('/api/polls/{id}/stats') }}</code>
        с заголовком <code>Authorization: Bearer &lt;токен&gt;</code>.
        Не более {{ config('polls.api_per_minute') }} запросов в минуту на токен.
    </p>

    @if (session('created_token'))
        <div class="alert alert-success created-link" role="status">
            Токен создан:
            <input type="text" readonly value="{{ session('created_token') }}" id="created-token" onclick="this.select()">
            <button type="button" class="btn btn-sm" data-copy-target="created-token">Скопировать</button>
            <div class="muted">Сохраните его сейчас: токен показывается один раз, в системе хранится только его хеш.</div>
        </div>
    @endif

    @can('create', App\Models\ApiToken::class)
        <div class="card">
            <h2>Новый токен</h2>
            <form method="POST" action="{{ route('admin.api-tokens.store') }}" class="inline-form">
                @csrf
                <div class="form-group">
                    <label for="name">Название</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="64" required
                           placeholder="Например: Дашборд деканата" class="@error('name') is-invalid @enderror">
                    @error('name')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn">Создать токен</button>
            </form>
        </div>
    @endcan

    <div class="card">
        @if ($tokens->isEmpty())
            <p class="muted">Токенов пока нет.</p>
        @else
            <table>
                <thead>
                <tr>
                    <th>Название</th>
                    <th>Создал</th>
                    <th>Создан</th>
                    <th>Последнее использование</th>
                    <th>Статус</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($tokens as $token)
                    <tr>
                        <td>{{ $token->name }}</td>
                        <td>{{ $token->author?->login ?? '—' }}</td>
                        <td>{{ App\Support\DisplayTime::format($token->created_at) }}</td>
                        <td>{{ App\Support\DisplayTime::format($token->last_used_at) }}</td>
                        <td>
                            @if ($token->isRevoked())
                                <span class="badge link-inactive">отозван {{ App\Support\DisplayTime::format($token->revoked_at) }}</span>
                            @else
                                <span class="badge link-active">действует</span>
                            @endif
                        </td>
                        <td>
                            @if (! $token->isRevoked())
                                @can('revoke', $token)
                                    <form method="POST" action="{{ route('admin.api-tokens.revoke', $token) }}"
                                          onsubmit="return confirm('Отозвать токен? Запросы с ним сразу перестанут работать.')">
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-sm">Отозвать</button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-copy-target]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.dataset.copyTarget);
                input.select();
                (navigator.clipboard ? navigator.clipboard.writeText(input.value) : Promise.reject())
                    .catch(function () { document.execCommand('copy'); })
                    .finally(function () { button.textContent = 'Скопировано'; });
            });
        });
    </script>
@endpush
