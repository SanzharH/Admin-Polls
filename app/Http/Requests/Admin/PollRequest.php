<?php

namespace App\Http\Requests\Admin;

use App\Enums\PollEditMode;
use App\Enums\QuestionType;
use App\Models\Poll;
use App\Models\Question;
use App\Services\PollService;
use App\Support\DisplayTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Создание и редактирование опроса со всеми вопросами и вариантами.
 *
 * Помимо правил полей здесь же на сервере проверяются правила редактирования
 * по состоянию опроса (PollEditMode): подмена данных формы через DevTools
 * или прямой POST не позволяет добавить вопрос в опубликованный опрос, сменить тип и т. д.
 */
class PollRequest extends FormRequest
{
    public const MIN_OPTIONS = 2;

    public const MAX_OPTIONS = 6;

    public function authorize(): bool
    {
        $poll = $this->poll();

        return $poll !== null
            ? $this->user()->can('update', $poll)
            : $this->user()->can('create', Poll::class);
    }

    /**
     * Обрезка пробелов и приведение флагов до валидации.
     */
    protected function prepareForValidation(): void
    {
        $questions = $this->input('questions');

        if (is_array($questions)) {
            foreach ($questions as $key => $question) {
                if (! is_array($question)) {
                    continue;
                }
                if (isset($question['text']) && is_string($question['text'])) {
                    $questions[$key]['text'] = trim($question['text']);
                }
                if (isset($question['options']) && is_array($question['options'])) {
                    foreach ($question['options'] as $optionKey => $option) {
                        if (is_array($option) && isset($option['text']) && is_string($option['text'])) {
                            $questions[$key]['options'][$optionKey]['text'] = trim($option['text']);
                        }
                    }
                }
            }
        }

        $this->merge([
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : $this->input('description'),
            'questions' => $questions,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', Rule::when($this->filled('starts_at'), ['after:starts_at'])],
            'auto_publish' => ['nullable', 'boolean'],

            'questions' => ['required', 'array', 'min:1'],
            'questions.*' => ['required', 'array'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.type' => ['required', Rule::enum(QuestionType::class)],
            'questions.*.text' => ['required', 'string', 'min:3', 'max:255'],
            'questions.*.is_required' => ['nullable', 'boolean'],
            'questions.*.min_choices' => ['nullable', 'integer', 'min:1'],
            'questions.*.max_choices' => ['nullable', 'integer', 'min:1'],
            'questions.*.scale_max' => ['nullable', 'integer'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*' => ['required', 'array'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
            'questions.*.options.*.text' => ['required', 'string', 'max:128'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'questions.required' => 'Добавьте хотя бы один вопрос.',
            'questions.min' => 'Добавьте хотя бы один вопрос.',
            'questions.*.text.required' => 'Введите текст вопроса.',
            'questions.*.text.min' => 'Текст вопроса — не короче 3 символов.',
            'questions.*.text.max' => 'Текст вопроса — не длиннее 255 символов.',
            'questions.*.type.required' => 'Выберите тип вопроса.',
            'questions.*.options.*.text.required' => 'Введите текст варианта.',
            'questions.*.options.*.text.max' => 'Текст варианта — не длиннее 128 символов.',
            'ends_at.after' => 'Окончание должно быть строго позже начала.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $questions = $this->input('questions');
                if (! is_array($questions)) {
                    return;
                }

                foreach ($questions as $key => $question) {
                    if (is_array($question)) {
                        $this->validateTypeRules($validator, (string) $key, $question);
                    }
                }

                $poll = $this->poll();
                if ($poll !== null) {
                    $this->validateEditRules($validator, $poll, $questions);
                }
            },
        ];
    }

    /**
     * Правила конкретного типа вопроса.
     *
     * @param  array<string, mixed>  $question
     */
    private function validateTypeRules(Validator $validator, string $key, array $question): void
    {
        $type = QuestionType::tryFrom((string) ($question['type'] ?? ''));
        if ($type === null) {
            return;
        }

        $options = is_array($question['options'] ?? null) ? $question['options'] : [];

        if ($type->hasOptions()) {
            $count = count($options);
            if ($count < self::MIN_OPTIONS || $count > self::MAX_OPTIONS) {
                $validator->errors()->add("questions.{$key}.options", 'Нужно от 2 до 6 вариантов ответа.');
            }

            // Уникальность вариантов в пределах вопроса без учёта регистра.
            $seen = [];
            foreach ($options as $optionKey => $option) {
                $normalized = mb_strtolower(trim((string) (is_array($option) ? ($option['text'] ?? '') : '')));
                if ($normalized === '') {
                    continue;
                }
                if (isset($seen[$normalized])) {
                    $validator->errors()->add("questions.{$key}.options.{$optionKey}.text", 'Такой вариант уже есть в этом вопросе.');
                }
                $seen[$normalized] = true;
            }
        }

        if ($type === QuestionType::Multiple) {
            $min = $question['min_choices'] ?? null;
            $max = $question['max_choices'] ?? null;

            if (! is_numeric($min) || ! is_numeric($max)) {
                $validator->errors()->add("questions.{$key}.min_choices", 'Укажите минимум и максимум выбранных вариантов.');
            } elseif (! ((int) $min >= 1 && (int) $min <= (int) $max && (int) $max <= count($options))) {
                $validator->errors()->add("questions.{$key}.min_choices", 'Должно выполняться: 1 ≤ минимум ≤ максимум ≤ количество вариантов.');
            }
        }

        if ($type === QuestionType::Scale && ! in_array((int) ($question['scale_max'] ?? 0), [5, 10], true)) {
            $validator->errors()->add("questions.{$key}.scale_max", 'Шкала может быть только до 5 или до 10.');
        }
    }

    /**
     * Правила редактирования по состоянию опроса.
     *
     * @param  array<int|string, mixed>  $questions
     */
    private function validateEditRules(Validator $validator, Poll $poll, array $questions): void
    {
        $mode = app(PollService::class)->editMode($poll);
        $existing = $poll->questions()->with('options')->get()->keyBy('id');

        if ($mode->canChangeCategory() === false && (int) $this->input('category_id') !== $poll->category_id) {
            $validator->errors()->add('category_id', 'После получения ответов категорию менять нельзя.');
        }

        $submittedIds = [];

        foreach ($questions as $key => $question) {
            if (! is_array($question)) {
                continue;
            }

            $id = isset($question['id']) && is_numeric($question['id']) ? (int) $question['id'] : null;

            if ($id === null) {
                if (! $mode->canChangeStructure()) {
                    $validator->errors()->add("questions.{$key}.text", 'В опубликованный или закрытый опрос нельзя добавлять вопросы.');
                }

                continue;
            }

            /** @var Question|null $current */
            $current = $existing->get($id);
            if ($current === null) {
                $validator->errors()->add("questions.{$key}.text", 'Вопрос не принадлежит этому опросу.');

                continue;
            }

            $submittedIds[] = $id;
            $this->validateOptionsBelong($validator, (string) $key, $question, $current, $mode);

            if (! $mode->canChangeStructure()) {
                $this->validateLockedParameters($validator, (string) $key, $question, $current);
            }
        }

        if (! $mode->canChangeStructure() && array_diff($existing->keys()->all(), $submittedIds) !== []) {
            $validator->errors()->add('questions', 'В опубликованном или закрытом опросе нельзя удалять вопросы.');
        }

        if (! $mode->canReorderQuestions() && $submittedIds !== $existing->keys()->all()) {
            $validator->errors()->add('questions', 'После получения ответов менять порядок вопросов нельзя.');
        }
    }

    /**
     * @param  array<string, mixed>  $question
     */
    private function validateOptionsBelong(Validator $validator, string $key, array $question, Question $current, PollEditMode $mode): void
    {
        $type = QuestionType::tryFrom((string) ($question['type'] ?? ''));
        if ($type === null || ! $type->hasOptions()) {
            return;
        }

        $currentOptionIds = $current->options->pluck('id')->all();
        $submittedOptionIds = [];

        foreach ((array) ($question['options'] ?? []) as $optionKey => $option) {
            $optionId = is_array($option) && isset($option['id']) && is_numeric($option['id']) ? (int) $option['id'] : null;

            if ($optionId === null) {
                if (! $mode->canChangeStructure()) {
                    $validator->errors()->add("questions.{$key}.options.{$optionKey}.text", 'В опубликованном или закрытом опросе нельзя добавлять варианты.');
                }

                continue;
            }

            if (! in_array($optionId, $currentOptionIds, true)) {
                $validator->errors()->add("questions.{$key}.options.{$optionKey}.text", 'Вариант не принадлежит этому вопросу.');

                continue;
            }

            $submittedOptionIds[] = $optionId;
        }

        if (! $mode->canChangeStructure() && array_diff($currentOptionIds, $submittedOptionIds) !== []) {
            $validator->errors()->add("questions.{$key}.options", 'В опубликованном или закрытом опросе нельзя удалять варианты.');
        }
    }

    /**
     * Тип, обязательность и параметры типа (min, max, N) после публикации не меняются.
     *
     * @param  array<string, mixed>  $question
     */
    private function validateLockedParameters(Validator $validator, string $key, array $question, Question $current): void
    {
        if (($question['type'] ?? null) !== $current->type->value) {
            $validator->errors()->add("questions.{$key}.type", 'После публикации тип вопроса менять нельзя.');

            return;
        }

        if ($this->toBool($question['is_required'] ?? false) !== $current->is_required) {
            $validator->errors()->add("questions.{$key}.is_required", 'После публикации обязательность вопроса менять нельзя.');
        }

        $parameters = match ($current->type) {
            QuestionType::Multiple => ['min_choices', 'max_choices'],
            QuestionType::Scale => ['scale_max'],
            default => [],
        };

        foreach ($parameters as $parameter) {
            if ((int) ($question[$parameter] ?? 0) !== (int) $current->{$parameter}) {
                $validator->errors()->add("questions.{$key}.{$parameter}", 'После публикации параметры вопроса менять нельзя.');
            }
        }
    }

    /**
     * Нормализованные данные опроса для сервиса. Даты переводятся в UTC.
     *
     * @return array{
     *     title: string, description: string, category_id: int, starts_at: ?Carbon,
     *     ends_at: ?Carbon, auto_publish: bool,
     *     questions: list<array{id: ?int, type: QuestionType, text: string, is_required: bool,
     *         min_choices: ?int, max_choices: ?int, scale_max: ?int, options: list<array{id: ?int, text: string}>}>
     * }
     */
    public function pollData(): array
    {
        $validated = $this->validated();

        $questions = [];
        foreach ($validated['questions'] as $question) {
            $type = QuestionType::from($question['type']);

            $options = [];
            if ($type->hasOptions()) {
                foreach ($question['options'] ?? [] as $option) {
                    $options[] = [
                        'id' => isset($option['id']) ? (int) $option['id'] : null,
                        'text' => $option['text'],
                    ];
                }
            }

            $questions[] = [
                'id' => isset($question['id']) ? (int) $question['id'] : null,
                'type' => $type,
                'text' => $question['text'],
                'is_required' => $this->toBool($question['is_required'] ?? false),
                'min_choices' => $type === QuestionType::Multiple ? (int) $question['min_choices'] : null,
                'max_choices' => $type === QuestionType::Multiple ? (int) $question['max_choices'] : null,
                'scale_max' => $type === QuestionType::Scale ? (int) $question['scale_max'] : null,
                'options' => $options,
            ];
        }

        return [
            'title' => $validated['title'],
            'description' => $validated['description'],
            'category_id' => (int) $validated['category_id'],
            'starts_at' => DisplayTime::fromInput($validated['starts_at'] ?? null),
            'ends_at' => DisplayTime::fromInput($validated['ends_at'] ?? null),
            'auto_publish' => $this->toBool($validated['auto_publish'] ?? false),
            'questions' => $questions,
        ];
    }

    private function poll(): ?Poll
    {
        $poll = $this->route('poll');

        return $poll instanceof Poll ? $poll : null;
    }

    private function toBool(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
