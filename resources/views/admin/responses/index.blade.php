@extends('layouts.admin')

@section('title', 'Ответы: '.$poll->title)

@section('content')
    <div class="page-header">
        <h1>Ответы</h1>
        <div class="actions">
            @can('exportResponses', $poll)
                <a class="btn" href="{{ route('admin.polls.responses.export', [$poll] + request()->query()) }}">Скачать CSV</a>
            @endcan
            <a class="btn btn-secondary" href="{{ route('admin.polls.show', $poll) }}">К опросу</a>
        </div>
    </div>
    <p class="muted">Опрос: <strong>{{ $poll->title }}</strong> @include('admin.polls._status', ['status' => $poll->status])</p>

    <form method="GET" action="{{ route('admin.polls.responses.index', $poll) }}" class="card filters">
        <div class="form-group">
            <label for="link">Ссылка</label>
            <select id="link" name="link" class="@error('link') is-invalid @enderror">
                <option value="">Все</option>
                @foreach ($links as $link)
                    <option value="{{ $link->id }}" @selected($filters['link'] === $link->id)>
                        {{ $link->title }} ({{ $link->code }}){{ $link->trashed() ? ' — удалена' : '' }}
                    </option>
                @endforeach
            </select>
            @error('link')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label for="from">С <span class="muted">({{ App\Support\DisplayTime::timezone() }})</span></label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] }}" class="@error('from') is-invalid @enderror">
            @error('from')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label for="to">По</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] }}" class="@error('to') is-invalid @enderror">
            @error('to')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label class="checkbox">
                <input type="checkbox" name="suspicious" value="1" @checked($filters['suspicious'])> Только подозрительные
            </label>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Показать</button>
            <a class="btn btn-secondary" href="{{ route('admin.polls.responses.index', $poll) }}">Сбросить</a>
        </div>
    </form>

    <p class="muted">Найдено: {{ App\Support\RussianPlural::format($responses->total(), ['ответ', 'ответа', 'ответов']) }}</p>

    @forelse ($responses as $response)
        @php($answersByQuestion = $response->answers->groupBy('question_id'))
        <div @class(['card', 'response-card', 'is-excluded' => $response->is_excluded])>
            <div class="response-head">
                <strong>№{{ $response->id }}</strong>
                <span>{{ App\Support\DisplayTime::format($response->submitted_at, 'd.m.Y H:i:s') }}</span>
                <span title="Длительность прохождения">⏱ {{ $response->formattedDuration() }}</span>
                @if ($response->is_suspicious)
                    <span class="badge badge-warning" title="Пройдено быстрее {{ config('polls.suspicious_seconds_per_question') }} с на вопрос">подозрительно быстро</span>
                @endif
                @if ($response->is_excluded)
                    <span class="badge">исключён из статистики</span>
                @endif
                @can('toggleExcluded', $response)
                    <form method="POST" class="response-action"
                          action="{{ route($response->is_excluded ? 'admin.polls.responses.include' : 'admin.polls.responses.exclude', [$poll, $response]) }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">{{ $response->is_excluded ? 'Вернуть в статистику' : 'Исключить' }}</button>
                    </form>
                @endcan
            </div>
            <dl class="response-meta">
                <dt>Ссылка</dt>
                <dd>{{ $response->shortLink->title }} (<code>{{ $response->shortLink->code }}</code>){{ $response->shortLink->trashed() ? ' — удалена' : '' }}</dd>
                <dt>IP</dt>
                <dd>{{ $response->ip_address }}</dd>
                <dt>User-Agent</dt>
                <dd class="user-agent">{{ $response->user_agent ?? '—' }}</dd>
            </dl>
            <ol class="response-answers">
                @foreach ($questions as $question)
                    @php($answers = $answersByQuestion->get($question->id, collect()))
                    <li>
                        <div class="muted">{{ $answers->first()?->question_text ?? $question->text }}</div>
                        @if ($answers->isEmpty())
                            <em class="muted">нет ответа</em>
                        @elseif ($question->type === App\Enums\QuestionType::Multiple)
                            <ul>
                                @foreach ($answers as $answer)
                                    <li>{{ $answer->option_text }}</li>
                                @endforeach
                            </ul>
                        @else
                            {{ app(App\Services\ResponseQueryService::class)->formatAnswer($question, $answers) }}
                            @if ($question->type === App\Enums\QuestionType::Scale)<span class="muted">из {{ $question->scale_max }}</span>@endif
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    @empty
        <div class="card"><p class="muted">Ответов не найдено.</p></div>
    @endforelse

    {{ $responses->links() }}
@endsection
