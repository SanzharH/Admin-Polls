@extends('layouts.admin')

@section('title', 'Удалённые опросы')

@section('content')
    <div class="page-header">
        <h1>Удалённые опросы</h1>
        <a class="btn btn-secondary" href="{{ route('admin.polls.index') }}">К списку опросов</a>
    </div>

    <div class="card">
        <p class="muted">Удалённые опросы доступны только для просмотра, восстановление невозможно.</p>
        @if ($polls->isEmpty())
            <p class="muted">Удалённых опросов нет.</p>
        @else
            <table>
                <thead>
                <tr>
                    <th>Заголовок</th>
                    <th>Категория</th>
                    <th>Статус</th>
                    <th>Ответов</th>
                    <th>Удалён</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($polls as $poll)
                    <tr>
                        <td><a href="{{ route('admin.polls.show', $poll) }}">{{ $poll->title }}</a></td>
                        <td>{{ $poll->category->title }}</td>
                        <td>@include('admin.polls._status', ['status' => $poll->status])</td>
                        <td>{{ $poll->responses_count }}</td>
                        <td>{{ App\Support\DisplayTime::format($poll->deleted_at) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            {{ $polls->links() }}
        @endif
    </div>
@endsection
