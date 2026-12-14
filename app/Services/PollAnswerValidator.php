<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Question;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Серверная проверка ответов участника.
 *
 * Любые данные из запроса считаются недоверенными: неверный тип значения,
 * чужой id варианта или значение вне шкалы дают ошибку валидации (а не 500).
 * Ключи ошибок — answers.{id вопроса}.
 */
class PollAnswerValidator
{
    public const TEXT_MAX_LENGTH = 500;

    /**
     * @param  Collection<int, Question>  $questions  вопросы опроса с вариантами
     * @return list<array{question: Question, option_ids: list<int>, scale: ?int, text: ?string}>
     *
     * @throws ValidationException
     */
    public function validate(Collection $questions, mixed $input): array
    {
        $input = is_array($input) ? $input : [];
        $errors = [];
        $answers = [];

        foreach ($questions as $question) {
            $value = $input[$question->id] ?? null;

            if ($this->isEmpty($value)) {
                if ($question->is_required) {
                    $errors["answers.{$question->id}"] = 'Ответьте на этот вопрос.';
                }

                continue;
            }

            $result = match ($question->type) {
                QuestionType::Single => $this->single($question, $value),
                QuestionType::Multiple => $this->multiple($question, $value),
                QuestionType::Scale => $this->scale($question, $value),
                QuestionType::Text => $this->text($value),
            };

            if (is_string($result)) {
                $errors["answers.{$question->id}"] = $result;

                continue;
            }

            $answers[] = ['question' => $question] + $result + ['option_ids' => [], 'scale' => null, 'text' => null];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $answers;
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null
            || $value === []
            || (is_string($value) && trim($value) === '');
    }

    /**
     * @return array{option_ids: list<int>}|string
     */
    private function single(Question $question, mixed $value): array|string
    {
        $optionId = $this->toId($value);

        if ($optionId === null || ! $question->options->contains('id', $optionId)) {
            return 'Выберите один из предложенных вариантов.';
        }

        return ['option_ids' => [$optionId]];
    }

    /**
     * @return array{option_ids: list<int>}|string
     */
    private function multiple(Question $question, mixed $value): array|string
    {
        if (! is_array($value)) {
            return 'Выберите варианты из списка.';
        }

        $ids = [];
        foreach ($value as $item) {
            $optionId = $this->toId($item);
            if ($optionId === null || ! $question->options->contains('id', $optionId)) {
                return 'Выберите варианты из списка.';
            }
            $ids[$optionId] = $optionId;
        }

        $count = count($ids);
        if ($count < $question->min_choices || $count > $question->max_choices) {
            return $question->min_choices === $question->max_choices
                ? "Выберите ровно {$question->min_choices}."
                : "Выберите от {$question->min_choices} до {$question->max_choices} вариантов.";
        }

        return ['option_ids' => array_values($ids)];
    }

    /**
     * @return array{scale: int}|string
     */
    private function scale(Question $question, mixed $value): array|string
    {
        $number = $this->toId($value);

        if ($number === null || $number < 1 || $number > $question->scale_max) {
            return "Выберите значение от 1 до {$question->scale_max}.";
        }

        return ['scale' => $number];
    }

    /**
     * @return array{text: string}|string
     */
    private function text(mixed $value): array|string
    {
        if (! is_string($value)) {
            return 'Введите текстовый ответ.';
        }

        $text = trim($value);
        if (mb_strlen($text) > self::TEXT_MAX_LENGTH) {
            return 'Ответ не должен быть длиннее '.self::TEXT_MAX_LENGTH.' символов.';
        }

        return ['text' => $text];
    }

    /**
     * Положительное целое из строки или числа; всё остальное — null.
     */
    private function toId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && preg_match('/^[1-9]\d{0,9}$/', $value) === 1) {
            return (int) $value;
        }

        return null;
    }
}
