@extends('layouts.admin')

@section('title', 'Статистика: '.$poll->title)

@php
    $answersWord = fn (int $count): string => App\Support\RussianPlural::format($count, ['ответ', 'ответа', 'ответов']);
@endphp

@section('content')
    <div class="page-header">
        <h1>Статистика</h1>
        <div class="actions">
            @can('viewResponses', $poll)
                <a class="btn btn-secondary" href="{{ route('admin.polls.responses.index', [$poll] + request()->only('link', 'from', 'to')) }}">Ответы</a>
            @endcan
            <a class="btn btn-secondary" href="{{ route('admin.polls.show', $poll) }}">К опросу</a>
        </div>
    </div>
    <p class="muted">Опрос: <strong>{{ $poll->title }}</strong> @include('admin.polls._status', ['status' => $poll->status])</p>

    <form method="GET" action="{{ route('admin.polls.stats', $poll) }}" class="card filters">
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
        <div class="actions">
            <button type="submit" class="btn">Показать</button>
            <a class="btn btn-secondary" href="{{ route('admin.polls.stats', $poll) }}">Сбросить</a>
        </div>
    </form>

    <div class="card">
        <strong>Всего прохождений: {{ $stats['responses_count'] }}</strong>
        <span class="muted">— исключённые прохождения не учитываются.</span>
    </div>

    @foreach ($stats['questions'] as $question)
        <div class="card stats-question">
            <h2>
                {{ $loop->iteration }}. {{ $question['text'] }}
                <span class="muted stats-type">({{ App\Enums\QuestionType::from($question['type'])->label() }})</span>
                — ответили {{ $question['answered'] }}
            </h2>
            @if ($question['skipped'] !== null)
                <p class="muted">Необязательный вопрос, пропусков: {{ $question['skipped'] }}</p>
            @endif

            @switch($question['type'])
                @case('single')
                @case('multiple')
                    <ul class="stats-options">
                        @foreach ($question['options'] as $option)
                            <li>
                                <div class="stats-row">
                                    <span>{{ $option['text'] }} – {{ $answersWord($option['count']) }} ({{ $option['percent'] }} %)</span>
                                </div>
                                <div class="bar"><span style="width: {{ min(100, $option['percent']) }}%"></span></div>
                            </li>
                        @endforeach
                    </ul>
                    @if ($question['type'] === 'multiple')
                        <p class="muted">Проценты — от числа ответивших на вопрос; можно было выбрать несколько вариантов, поэтому сумма может превышать 100 %.</p>
                    @endif
                    @break

                @case('scale')
                    @if ($question['answered'] > 0)
                        <p>
                            Среднее: <strong>{{ number_format($question['average'], 2, ',', '') }}</strong>,
                            медиана: <strong>{{ str_replace('.', ',', (string) $question['median']) }}</strong>
                            <span class="muted">(шкала от 1 до {{ $question['scale_max'] }})</span>
                        </p>
                    @endif
                    @php($maxCount = max(1, max($question['distribution'])))
                    <ul class="stats-options">
                        @foreach ($question['distribution'] as $value => $count)
                            <li>
                                <div class="stats-row"><span>{{ $value }} – {{ $answersWord($count) }}</span></div>
                                <div class="bar"><span style="width: {{ round($count / $maxCount * 100) }}%"></span></div>
                            </li>
                        @endforeach
                    </ul>
                    @break

                @case('text')
                    <p>Получено: {{ $answersWord($question['answered']) }}.</p>
                    @if ($question['latest'] !== [])
                        <p class="muted">Последние {{ count($question['latest']) }}:</p>
                        <ul class="stats-texts">
                            @foreach ($question['latest'] as $answer)
                                <li>
                                    {{ $answer['text'] }}
                                    <span class="muted">— {{ App\Support\DisplayTime::format($answer['submitted_at']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @break
            @endswitch
        </div>
    @endforeach
@endsection
