<?php

namespace App\Services;

use App\Enums\PollStatus;
use App\Enums\QuestionType;
use App\Exceptions\DomainRuleException;
use App\Models\Poll;
use App\Models\Question;

/**
 * Переходы статусов опроса: черновик → опубликован → закрыт.
 *
 * - Опубликовать можно только опрос, в котором есть хотя бы один вопрос
 *   и все вопросы удовлетворяют правилам своего типа.
 * - Закрытый опрос можно снова опубликовать, только если дата окончания
 *   не задана или ещё не наступила.
 * - Вернуть опрос в черновик нельзя.
 */
class PollStatusService
{
    /**
     * @throws DomainRuleException
     */
    public function changeStatus(Poll $poll, PollStatus $target): Poll
    {
        match ($target) {
            PollStatus::Published => $this->publish($poll),
            PollStatus::Closed => $this->close($poll),
            PollStatus::Draft => throw new DomainRuleException('Вернуть опрос в черновик нельзя.'),
        };

        return $poll;
    }

    /**
     * @throws DomainRuleException
     */
    public function publish(Poll $poll): void
    {
        if ($poll->isPublished()) {
            throw new DomainRuleException('Опрос уже опубликован.');
        }

        if ($poll->isClosed() && $poll->ends_at !== null && $poll->ends_at->isPast()) {
            throw new DomainRuleException('Закрытый опрос нельзя опубликовать снова: дата окончания уже наступила.');
        }

        $problems = $this->publicationProblems($poll);
        if ($problems !== []) {
            throw new DomainRuleException('Опрос нельзя опубликовать: '.implode(' ', $problems));
        }

        $poll->status = PollStatus::Published;
        $poll->auto_publish = false;
        $poll->save();
    }

    /**
     * @throws DomainRuleException
     */
    public function close(Poll $poll): void
    {
        if (! $poll->isPublished()) {
            throw new DomainRuleException('Закрыть можно только опубликованный опрос.');
        }

        $poll->status = PollStatus::Closed;
        $poll->save();
    }

    /**
     * Проверка, что опрос готов к публикации. Возвращает список проблем.
     *
     * @return list<string>
     */
    public function publicationProblems(Poll $poll): array
    {
        $questions = $poll->questions()->with('options')->get();

        if ($questions->isEmpty()) {
            return ['в опросе нет ни одного вопроса.'];
        }

        $problems = [];
        foreach ($questions as $index => $question) {
            $problem = $this->questionProblem($question);
            if ($problem !== null) {
                $problems[] = sprintf('вопрос %d — %s.', $index + 1, $problem);
            }
        }

        return $problems;
    }

    private function questionProblem(Question $question): ?string
    {
        $optionsCount = $question->options->count();

        if ($question->type->hasOptions()) {
            if ($optionsCount < 2 || $optionsCount > 6) {
                return 'нужно от 2 до 6 вариантов ответа';
            }

            $normalized = $question->options->map(fn ($option) => mb_strtolower(trim($option->text)));
            if ($normalized->unique()->count() !== $optionsCount) {
                return 'варианты ответа повторяются';
            }
        } elseif ($optionsCount > 0) {
            return 'для этого типа варианты ответа не задаются';
        }

        return match ($question->type) {
            QuestionType::Multiple => ((int) $question->min_choices >= 1
                && $question->min_choices <= $question->max_choices
                && $question->max_choices <= $optionsCount) ? null : 'неверные минимум и максимум выбранных вариантов',
            QuestionType::Scale => in_array($question->scale_max, [5, 10], true) ? null : 'шкала должна быть до 5 или до 10',
            default => null,
        };
    }
}
