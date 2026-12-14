@extends('layouts.public')

@section('title', $poll->title)

@section('content')
    <div class="card">
        <p class="muted">{{ $poll->category->title }}</p>
        <h1>{{ $poll->title }}</h1>
        @if ($poll->description)
            <p class="poll-description">{{ $poll->description }}</p>
        @endif
        <p class="muted">Вопросы, отмеченные <span class="required">*</span>, обязательны.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            {{ $errors->first('form') ?: 'Проверьте ответы — ошибки отмечены у вопросов.' }}
        </div>
    @endif

    <form method="POST" action="{{ route('public.poll.submit', $link->code) }}" id="poll-pass-form" novalidate>
        @csrf
        <input type="hidden" name="form_token" value="{{ $formToken }}">

        @foreach ($questions as $question)
            @php($name = 'answers['.$question->id.']')
            @php($old = old('answers.'.$question->id))
            <fieldset class="card pass-question @error('answers.'.$question->id) has-error @enderror"
                      data-question data-type="{{ $question->type->value }}"
                      data-required="{{ $question->is_required ? 1 : 0 }}"
                      data-min="{{ $question->min_choices }}" data-max="{{ $question->max_choices }}">
                <legend>
                    {{ $loop->iteration }}. {{ $question->text }}
                    @if ($question->is_required)<span class="required" title="Обязательный вопрос">*</span>@endif
                </legend>

                @switch($question->type)
                    @case(App\Enums\QuestionType::Single)
                        @foreach ($question->options as $option)
                            <label class="choice">
                                <input type="radio" name="{{ $name }}" value="{{ $option->id }}" @checked((string) $old === (string) $option->id)>
                                {{ $option->text }}
                            </label>
                        @endforeach
                        @break

                    @case(App\Enums\QuestionType::Multiple)
                        <p class="muted hint">
                            {{ $question->min_choices === $question->max_choices
                                ? 'Выберите '.$question->min_choices
                                : 'Выберите от '.$question->min_choices.' до '.$question->max_choices }}
                        </p>
                        @foreach ($question->options as $option)
                            <label class="choice">
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $option->id }}"
                                       @checked(is_array($old) && in_array((string) $option->id, array_map('strval', $old), true))>
                                {{ $option->text }}
                            </label>
                        @endforeach
                        @break

                    @case(App\Enums\QuestionType::Scale)
                        <div class="scale">
                            @for ($value = 1; $value <= $question->scale_max; $value++)
                                <label class="scale-point">
                                    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked((string) $old === (string) $value)>
                                    <span>{{ $value }}</span>
                                </label>
                            @endfor
                        </div>
                        @break

                    @case(App\Enums\QuestionType::Text)
                        <textarea name="{{ $name }}" maxlength="{{ App\Services\PollAnswerValidator::TEXT_MAX_LENGTH }}" rows="3">{{ is_string($old) ? $old : '' }}</textarea>
                        <p class="muted hint">Не более {{ App\Services\PollAnswerValidator::TEXT_MAX_LENGTH }} символов.</p>
                        @break
                @endswitch

                @error('answers.'.$question->id)
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </fieldset>
        @endforeach

        <div class="pass-footer">
            <button type="submit" class="btn" data-submit>Завершить опрос</button>
            <span class="muted" data-submit-hint hidden>Ответьте на все обязательные вопросы, чтобы отправить форму.</span>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/poll-pass.js') }}"></script>
@endpush
