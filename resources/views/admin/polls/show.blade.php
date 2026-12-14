@extends('layouts.admin')

@section('title', $poll->title)

@section('content')
    <div class="page-header">
        <h1>{{ $poll->title }}</h1>
        <div class="actions">
            @can('update', $poll)
                <a class="btn" href="{{ route('admin.polls.edit', $poll) }}">Редактировать</a>
            @endcan
            @can('changeStatus', $poll)
                @php
                    $transition = match ($poll->status) {
                        App\Enums\PollStatus::Draft => [App\Enums\PollStatus::Published, 'Опубликовать'],
                        App\Enums\PollStatus::Published => [App\Enums\PollStatus::Closed, 'Закрыть'],
                        App\Enums\PollStatus::Closed => [App\Enums\PollStatus::Published, 'Опубликовать снова'],
                    };
                @endphp
                <form method="POST" action="{{ route('admin.polls.status', $poll) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $transition[0]->value }}">
                    <button type="submit" class="btn btn-secondary">{{ $transition[1] }}</button>
                </form>
            @endcan
            @can('viewStats', $poll)
                <a class="btn btn-secondary" href="{{ route('admin.polls.stats', $poll) }}">Статистика</a>
            @endcan
            @can('viewResponses', $poll)
                <a class="btn btn-secondary" href="{{ route('admin.polls.responses.index', $poll) }}">Ответы ({{ $poll->responses_count }})</a>
            @endcan
            @if (! $poll->trashed())
                @can('viewAny', App\Models\ShortLink::class)
                    <a class="btn btn-secondary" href="{{ route('admin.polls.links.index', $poll) }}">Ссылки</a>
                @endcan
            @endif
            @can('copy', $poll)
                <form method="POST" action="{{ route('admin.polls.copy', $poll) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Копировать</button>
                </form>
            @endcan
            <a class="btn btn-secondary" href="{{ $poll->trashed() ? route('admin.polls.deleted') : route('admin.polls.index') }}">К списку</a>
        </div>
    </div>

    @if ($poll->trashed())
        <div class="alert alert-error">Опрос удалён {{ App\Support\DisplayTime::format($poll->deleted_at) }}. Доступен только просмотр.</div>
    @endif

    @if ($publicationProblems !== [])
        <div class="alert alert-error">
            Опрос пока нельзя опубликовать:
            <ul>
                @foreach ($publicationProblems as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <dl class="details">
            <dt>Категория</dt><dd>{{ $poll->category->title }}</dd>
            <dt>Статус</dt><dd>@include('admin.polls._status', ['status' => $poll->status])</dd>
            <dt>Период</dt>
            <dd>{{ App\Support\DisplayTime::format($poll->starts_at) }} — {{ App\Support\DisplayTime::format($poll->ends_at) }}
                <span class="muted">({{ App\Support\DisplayTime::timezone() }})</span></dd>
            <dt>Ответов</dt><dd>{{ $poll->responses_count }}</dd>
            <dt>Описание</dt><dd class="pre-line">{{ $poll->description }}</dd>
        </dl>
    </div>

    <div class="card">
        <h2>Вопросы</h2>
        <ol class="question-list">
            @foreach ($poll->questions as $question)
                <li>
                    <strong>{{ $question->text }}</strong>@if ($question->is_required) <span class="required">*</span>@endif
                    <div class="muted">
                        {{ $question->type->label() }}
                        @if ($question->type === App\Enums\QuestionType::Multiple)
                            · выбрать от {{ $question->min_choices }} до {{ $question->max_choices }}
                        @elseif ($question->type === App\Enums\QuestionType::Scale)
                            · от 1 до {{ $question->scale_max }}
                        @endif
                    </div>
                    @if ($question->options->isNotEmpty())
                        <ul>
                            @foreach ($question->options as $option)
                                <li>{{ $option->text }}</li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
@endsection
