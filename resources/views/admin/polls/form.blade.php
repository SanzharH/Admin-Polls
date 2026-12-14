@extends('layouts.admin')

@section('title', $poll->exists ? 'Редактирование опроса' : 'Новый опрос')

@section('content')
    <div class="page-header">
        <h1>{{ $poll->exists ? 'Редактирование опроса' : 'Новый опрос' }}</h1>
        <a class="btn btn-secondary" href="{{ $poll->exists ? route('admin.polls.show', $poll) : route('admin.polls.index') }}">Отмена</a>
    </div>

    @if ($poll->exists)
        <div class="alert {{ $mode->canChangeStructure() ? 'alert-success' : 'alert-error' }}">{{ $mode->description() }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error">Исправьте ошибки в форме — они отмечены у соответствующих полей.</div>
    @endif

    @php
        $lockCategory = ! $mode->canChangeCategory();
        $questionKeys = array_map('intval', array_keys($questions));
    @endphp

    <form method="POST" id="poll-form"
          action="{{ $poll->exists ? route('admin.polls.update', $poll) : route('admin.polls.store') }}">
        @csrf
        @if ($poll->exists)
            @method('PUT')
        @endif

        <div class="card">
            <div class="form-group">
                <label for="title">Заголовок</label>
                <input id="title" type="text" name="title" value="{{ old('title', $poll->title) }}" maxlength="255"
                       @class(['is-invalid' => $errors->has('title')])>
                @error('title')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label for="description">Описание</label>
                <textarea id="description" name="description" maxlength="2000"
                          @class(['is-invalid' => $errors->has('description')])>{{ old('description', $poll->description) }}</textarea>
                @error('description')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="question-grid three">
                <div class="form-group">
                    <label for="category_id">Категория</label>
                    @if ($lockCategory)
                        <input type="hidden" name="category_id" value="{{ $poll->category_id }}">
                    @endif
                    <select id="category_id" @unless ($lockCategory) name="category_id" @endunless @disabled($lockCategory)
                            @class(['is-invalid' => $errors->has('category_id')])>
                        <option value="">— выберите —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $poll->category_id) === $category->id)>{{ $category->title }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="starts_at">Начало <span class="muted">({{ App\Support\DisplayTime::timezone() }})</span></label>
                    <input id="starts_at" type="datetime-local" name="starts_at" value="{{ $startsAt }}"
                           @class(['is-invalid' => $errors->has('starts_at')])>
                    @error('starts_at')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="ends_at">Окончание <span class="muted">({{ App\Support\DisplayTime::timezone() }})</span></label>
                    <input id="ends_at" type="datetime-local" name="ends_at" value="{{ $endsAt }}"
                           @class(['is-invalid' => $errors->has('ends_at')])>
                    @error('ends_at')<div class="field-error">{{ $message }}</div>@enderror
                </div>
            </div>

            @if (! $poll->exists || $poll->isDraft())
                <div class="form-group">
                    <input type="hidden" name="auto_publish" value="0">
                    <label class="checkbox">
                        <input type="checkbox" name="auto_publish" value="1" @checked(old('auto_publish', $poll->auto_publish))>
                        Опубликовать автоматически, когда наступит время начала
                    </label>
                </div>
            @endif
        </div>

        <h2>Вопросы</h2>
        @error('questions')<div class="alert alert-error">{{ $message }}</div>@enderror

        <div data-questions data-next-key="{{ $questionKeys === [] ? 0 : max($questionKeys) + 1 }}">
            @foreach ($questions as $key => $q)
                @include('admin.polls._question', ['key' => $key, 'q' => $q])
            @endforeach
        </div>

        <div class="actions form-footer">
            @if ($mode->canChangeStructure())
                <button type="button" class="btn btn-secondary" data-action="add-question">+ Добавить вопрос</button>
            @endif
            <button type="submit" class="btn">Сохранить</button>
        </div>
    </form>

    <template id="question-template">
        @include('admin.polls._question', ['key' => '__Q__', 'q' => ['type' => 'single', 'is_required' => '1', 'options' => []], 'mode' => App\Enums\PollEditMode::Full])
    </template>
    <template id="option-template">
        @include('admin.polls._option', ['qKey' => '__Q__', 'oKey' => '__O__', 'o' => [], 'locked' => false])
    </template>
@endsection

@push('scripts')
    <script src="{{ asset('js/poll-form.js') }}"></script>
@endpush
