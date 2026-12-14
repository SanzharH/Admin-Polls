{{-- Вопрос опроса. Также используется как <template> для JS (key = __Q__). --}}
@php
    $locked = ! $mode->canChangeStructure();
    $type = $q['type'] ?? 'single';
    $isRequired = filter_var($q['is_required'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $hasOptions = in_array($type, ['single', 'multiple'], true);
    $field = fn (string $name) => "questions[{$key}][{$name}]";
    $error = fn (string $name) => $errors->first("questions.{$key}.{$name}");
    $options = is_array($q['options'] ?? null) ? $q['options'] : [];
@endphp
<fieldset class="question" data-question data-key="{{ $key }}"
          data-next-option="{{ $options === [] ? 0 : max(array_map('intval', array_keys($options))) + 1 }}">
    <legend>
        Вопрос <span data-number></span>
        @if ($mode->canReorderQuestions())
            <button type="button" class="btn btn-secondary btn-sm" data-action="move-up" title="Выше">↑</button>
            <button type="button" class="btn btn-secondary btn-sm" data-action="move-down" title="Ниже">↓</button>
        @endif
        @unless ($locked)
            <button type="button" class="btn btn-danger btn-sm" data-action="remove-question">Удалить вопрос</button>
        @endunless
    </legend>

    @if (! empty($q['id']))
        <input type="hidden" name="{{ $field('id') }}" value="{{ $q['id'] }}">
    @endif

    <div class="question-grid">
        <div class="form-group">
            <label>Текст вопроса</label>
            <input type="text" name="{{ $field('text') }}" value="{{ $q['text'] ?? '' }}" maxlength="255"
                   @class(['is-invalid' => $error('text')])>
            @if ($error('text'))<div class="field-error">{{ $error('text') }}</div>@endif
        </div>

        <div class="form-group">
            <label>Тип</label>
            @if ($locked)
                <input type="hidden" name="{{ $field('type') }}" value="{{ $type }}" data-type>
                <select disabled>
                    @foreach ($types as $option)
                        <option @selected($option->value === $type)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            @else
                <select name="{{ $field('type') }}" data-type @class(['is-invalid' => $error('type')])>
                    @foreach ($types as $option)
                        <option value="{{ $option->value }}" @selected($option->value === $type)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            @endif
            @if ($error('type'))<div class="field-error">{{ $error('type') }}</div>@endif
        </div>
    </div>

    <div class="form-group">
        @if ($locked)
            <input type="hidden" name="{{ $field('is_required') }}" value="{{ $isRequired ? 1 : 0 }}">
            <label class="checkbox"><input type="checkbox" disabled @checked($isRequired)> Обязательный вопрос</label>
        @else
            <input type="hidden" name="{{ $field('is_required') }}" value="0">
            <label class="checkbox"><input type="checkbox" name="{{ $field('is_required') }}" value="1" @checked($isRequired)> Обязательный вопрос</label>
        @endif
        @if ($error('is_required'))<div class="field-error">{{ $error('is_required') }}</div>@endif
    </div>

    <div class="question-section" data-section="multiple" @if ($type !== 'multiple') hidden @endif>
        <div class="question-grid">
            <div class="form-group">
                <label>Минимум выбранных</label>
                <input type="number" min="1" max="6" name="{{ $field('min_choices') }}" value="{{ $q['min_choices'] ?? 1 }}"
                       @readonly($locked) @disabled($type !== 'multiple') @class(['is-invalid' => $error('min_choices')])>
            </div>
            <div class="form-group">
                <label>Максимум выбранных</label>
                <input type="number" min="1" max="6" name="{{ $field('max_choices') }}" value="{{ $q['max_choices'] ?? 2 }}"
                       @readonly($locked) @disabled($type !== 'multiple') @class(['is-invalid' => $error('max_choices')])>
            </div>
        </div>
        @if ($error('min_choices'))<div class="field-error">{{ $error('min_choices') }}</div>@endif
        @if ($error('max_choices'))<div class="field-error">{{ $error('max_choices') }}</div>@endif
    </div>

    <div class="question-section" data-section="scale" @if ($type !== 'scale') hidden @endif>
        <div class="form-group">
            <label>Шкала от 1 до</label>
            @if ($locked)
                <input type="hidden" name="{{ $field('scale_max') }}" value="{{ $q['scale_max'] ?? 5 }}" @disabled($type !== 'scale')>
                <select disabled><option>{{ $q['scale_max'] ?? 5 }}</option></select>
            @else
                <select name="{{ $field('scale_max') }}" @disabled($type !== 'scale') @class(['is-invalid' => $error('scale_max')])>
                    @foreach ([5, 10] as $max)
                        <option value="{{ $max }}" @selected((int) ($q['scale_max'] ?? 5) === $max)>{{ $max }}</option>
                    @endforeach
                </select>
            @endif
            @if ($error('scale_max'))<div class="field-error">{{ $error('scale_max') }}</div>@endif
        </div>
    </div>

    <div class="question-section" data-section="options" @unless ($hasOptions) hidden @endunless>
        <label>Варианты ответа <span class="muted">(от 2 до 6)</span></label>
        <div data-options>
            @foreach ($options as $oKey => $o)
                @include('admin.polls._option', ['qKey' => $key, 'oKey' => $oKey, 'o' => $o, 'locked' => $locked])
            @endforeach
        </div>
        @if ($error('options'))<div class="field-error">{{ $error('options') }}</div>@endif
        @unless ($locked)
            <button type="button" class="btn btn-secondary btn-sm" data-action="add-option">+ Вариант</button>
        @endunless
    </div>
</fieldset>
