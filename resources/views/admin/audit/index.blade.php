@extends('layouts.admin')

@section('title', 'Журнал действий')

@php
    $formatValue = function (mixed $value): string {
        return match (true) {
            $value === null => '—',
            is_bool($value) => $value ? 'да' : 'нет',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    };
@endphp

@section('content')
    <div class="page-header">
        <h1>Журнал действий</h1>
    </div>
    <p class="muted">Записи журнала нельзя изменить или удалить. Время — {{ App\Support\DisplayTime::timezone() }}.</p>

    <form method="GET" action="{{ route('admin.audit.index') }}" class="card filters">
        <div class="form-group">
            <label for="user">Пользователь</label>
            <select id="user" name="user" class="@error('user') is-invalid @enderror">
                <option value="">Все</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected($filters['user'] === $user->id)>{{ $user->login }} ({{ $user->role->label() }})</option>
                @endforeach
            </select>
            @error('user')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label for="entity">Сущность</label>
            <select id="entity" name="entity" class="@error('entity') is-invalid @enderror">
                <option value="">Все</option>
                @foreach ($entities as $type => $label)
                    <option value="{{ $type }}" @selected($filters['entity'] === $type)>{{ $label }}</option>
                @endforeach
            </select>
            @error('entity')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label for="from">С</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] }}" class="@error('from') is-invalid @enderror">
            @error('from')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label for="to">По</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] }}" class="@error('to') is-invalid @enderror">
            @error('to')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="actions">
            <button type="submit" class="btn">Показать</button>
            <a class="btn btn-secondary" href="{{ route('admin.audit.index') }}">Сбросить</a>
        </div>
    </form>

    <div class="card">
        @if ($logs->isEmpty())
            <p class="muted">Записей не найдено.</p>
        @else
            <table class="audit-table">
                <thead>
                <tr>
                    <th>Дата и время</th>
                    <th>Пользователь</th>
                    <th>IP</th>
                    <th>Действие</th>
                    <th>Сущность</th>
                    <th>Изменения</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td class="nowrap">{{ App\Support\DisplayTime::format($log->created_at, 'd.m.Y H:i:s') }}</td>
                        <td>{{ $log->user?->login ?? '—' }}</td>
                        <td>{{ $log->ip_address ?? '—' }}</td>
                        <td><span class="badge audit-{{ $log->action }}">{{ $log->actionLabel() }}</span></td>
                        <td class="nowrap">{{ $log->entityLabel() }} №{{ $log->entity_id }}</td>
                        <td>
                            @php($fields = array_unique(array_merge(array_keys($log->old_values ?? []), array_keys($log->new_values ?? []))))
                            <table class="audit-changes">
                                @foreach ($fields as $field)
                                    <tr>
                                        <th>{{ $field }}</th>
                                        @if ($log->action === App\Models\AuditLog::ACTION_UPDATED)
                                            <td class="old">{{ $formatValue($log->old_values[$field] ?? null) }}</td>
                                            <td>→</td>
                                        @endif
                                        <td>{{ $formatValue($log->new_values[$field] ?? $log->old_values[$field] ?? null) }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{ $logs->links() }}
@endsection
