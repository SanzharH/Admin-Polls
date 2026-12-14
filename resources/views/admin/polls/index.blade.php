@extends('layouts.admin')

@section('title', 'Опросы')

@php
    $sortLink = function (string $column, string $label) use ($filters) {
        $isActive = $filters['sort'] === $column;
        $direction = $isActive && $filters['direction'] === 'desc' ? 'asc' : 'desc';
        $arrow = $isActive ? ($filters['direction'] === 'desc' ? ' ↓' : ' ↑') : '';
        $url = request()->fullUrlWithQuery(['sort' => $column, 'direction' => $direction, 'page' => null]);

        return '<a href="'.e($url).'">'.e($label).$arrow.'</a>';
    };
@endphp

@section('content')
    <div class="page-header">
        <h1>Опросы</h1>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('admin.polls.deleted') }}">Удалённые опросы</a>
            @can('create', App\Models\Poll::class)
                <a class="btn" href="{{ route('admin.polls.create') }}">Создать опрос</a>
            @endcan
        </div>
    </div>

    <form method="GET" action="{{ route('admin.polls.index') }}" class="card filters">
        <div class="form-group">
            <label for="search">Поиск по заголовку</label>
            <input id="search" type="search" name="search" value="{{ $filters['search'] }}" maxlength="255">
        </div>
        <div class="form-group">
            <label for="category">Категория</label>
            <select id="category" name="category">
                <option value="">Все</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>{{ $category->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="status">Статус</label>
            <select id="status" name="status">
                <option value="">Все</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="direction" value="{{ $filters['direction'] }}">
        <div class="actions">
            <button type="submit" class="btn">Найти</button>
            <a class="btn btn-secondary" href="{{ route('admin.polls.index') }}">Сбросить</a>
        </div>
    </form>

    <div class="card">
        @if ($polls->isEmpty())
            <p class="muted">Опросы не найдены.</p>
        @else
            <table>
                <thead>
                <tr>
                    <th>Заголовок</th>
                    <th>Категория</th>
                    <th>Статус</th>
                    <th>{!! $sortLink('responses_count', 'Ответов') !!}</th>
                    <th>{!! $sortLink('created_at', 'Создан') !!}</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($polls as $poll)
                    <tr>
                        <td><a href="{{ route('admin.polls.show', $poll) }}">{{ $poll->title }}</a></td>
                        <td>{{ $poll->category->title }}</td>
                        <td>@include('admin.polls._status', ['status' => $poll->status])</td>
                        <td>{{ $poll->responses_count }}</td>
                        <td>{{ App\Support\DisplayTime::format($poll->created_at) }}</td>
                        <td>
                            <div class="actions">
                                @can('update', $poll)
                                    <a class="btn btn-secondary btn-sm" href="{{ route('admin.polls.edit', $poll) }}">Изменить</a>
                                @endcan
                                @can('delete', $poll)
                                    <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}"
                                          onsubmit="return confirm('Удалить опрос? Короткие ссылки перестанут работать.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p class="muted">Найдено: {{ $polls->total() }}</p>
            {{ $polls->links() }}
        @endif
    </div>
@endsection
