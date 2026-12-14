<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Poll;
use App\Models\Question;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Статистика опроса.
 *
 * Все подсчёты выполняет MySQL (COUNT, GROUP BY, оконная функция для последних
 * текстовых ответов). Число запросов постоянное — 7 — и не зависит ни от количества
 * вопросов, ни от количества прохождений. Исключённые прохождения не учитываются.
 * Тексты вопросов и вариантов — актуальные (в отличие от просмотра ответов).
 *
 * @phpstan-type OptionStats array{id: int, text: string, count: int, percent: int}
 * @phpstan-type QuestionStats array{
 *     id: int, type: string, text: string, is_required: bool, answered: int, skipped: ?int,
 *     options?: list<OptionStats>, scale_max?: int, average?: ?float, median?: int|float|null,
 *     distribution?: array<string, int>, latest?: list<array{text: string, submitted_at: Carbon}>
 * }
 */
class PollStatsService
{
    public const LATEST_TEXTS = 10;

    /**
     * @param  array{link: ?int, from: ?string, to: ?string}  $filters
     * @return array{responses_count: int, questions: list<QuestionStats>}
     */
    public function forPoll(Poll $poll, array $filters): array
    {
        $questions = $poll->questions()->with('options')->get();
        $responsesCount = $this->responses($poll, $filters)->count();

        // Сколько прохождений ответили на каждый вопрос.
        $answered = $this->answers($poll, $filters)
            ->selectRaw('ra.question_id, COUNT(DISTINCT ra.poll_response_id) AS total')
            ->groupBy('ra.question_id')
            ->pluck('total', 'question_id');

        // Выборы вариантов (single и multiple).
        $optionCounts = $this->answers($poll, $filters)
            ->whereNotNull('ra.question_option_id')
            ->selectRaw('ra.question_option_id, COUNT(*) AS total')
            ->groupBy('ra.question_option_id')
            ->pluck('total', 'question_option_id');

        // Распределение значений шкал.
        $scaleCounts = $this->answers($poll, $filters)
            ->whereNotNull('ra.scale_value')
            ->selectRaw('ra.question_id, ra.scale_value, COUNT(*) AS total')
            ->groupBy('ra.question_id', 'ra.scale_value')
            ->get()
            ->groupBy('question_id');

        $latestTexts = $this->latestTexts($poll, $filters);

        return [
            'responses_count' => $responsesCount,
            'questions' => $questions->map(function (Question $question) use ($responsesCount, $answered, $optionCounts, $scaleCounts, $latestTexts): array {
                $answeredCount = (int) ($answered[$question->id] ?? 0);

                $stats = [
                    'id' => $question->id,
                    'type' => $question->type->value,
                    'text' => $question->text,
                    'is_required' => $question->is_required,
                    'answered' => $answeredCount,
                    // Пропуски имеют смысл только для необязательных вопросов.
                    'skipped' => $question->is_required ? null : max(0, $responsesCount - $answeredCount),
                ];

                return $stats + match ($question->type) {
                    QuestionType::Single => ['options' => $this->singleOptions($question, $optionCounts, $answeredCount)],
                    QuestionType::Multiple => ['options' => $this->multipleOptions($question, $optionCounts, $answeredCount)],
                    QuestionType::Scale => $this->scale($question, $scaleCounts->get($question->id, collect())),
                    QuestionType::Text => ['latest' => $latestTexts->get($question->id, collect())->map(fn (object $row): array => [
                        'text' => $row->text_value,
                        'submitted_at' => Carbon::parse($row->submitted_at, 'UTC'),
                    ])->values()->all()],
                };
            })->values()->all(),
        ];
    }

    /**
     * Проценты по методу наибольшего остатка: каждому варианту — целая часть
     * от count × 100 / answered, а недостающие до 100 единицы получают варианты
     * с наибольшими дробными остатками. При равных остатках — вариант с меньшим
     * порядковым номером. Поэтому сумма всегда ровно 100 (если ответы есть).
     *
     * Остатки сравниваются в целых числах ((count × 100) mod answered), чтобы
     * не зависеть от погрешностей float.
     *
     * @param  list<int>  $counts  количества в порядке вариантов
     * @return list<int>
     */
    public static function largestRemainder(array $counts, int $total): array
    {
        if ($total <= 0) {
            return array_fill(0, count($counts), 0);
        }

        $percents = [];
        $remainders = [];
        foreach ($counts as $index => $count) {
            $percents[$index] = intdiv($count * 100, $total);
            $remainders[$index] = ($count * 100) % $total;
        }

        $order = array_keys($counts);
        usort($order, fn (int $a, int $b): int => [$remainders[$b], $a] <=> [$remainders[$a], $b]);

        $missing = 100 - array_sum($percents);
        foreach (array_slice($order, 0, max(0, $missing)) as $index) {
            $percents[$index]++;
        }

        return $percents;
    }

    /**
     * Прохождения опроса с учётом фильтров, без исключённых.
     *
     * @param  array{link: ?int, from: ?string, to: ?string}  $filters
     */
    private function responses(Poll $poll, array $filters): Builder
    {
        return $this->applyFilters(DB::table('poll_responses as pr'), $poll, $filters);
    }

    /**
     * Ответы на вопросы, соединённые с прохождениями (для фильтрации).
     *
     * @param  array{link: ?int, from: ?string, to: ?string}  $filters
     */
    private function answers(Poll $poll, array $filters): Builder
    {
        return $this->applyFilters(
            DB::table('response_answers as ra')->join('poll_responses as pr', 'pr.id', '=', 'ra.poll_response_id'),
            $poll,
            $filters,
        );
    }

    /**
     * @param  array{link: ?int, from: ?string, to: ?string}  $filters
     */
    private function applyFilters(Builder $query, Poll $poll, array $filters): Builder
    {
        $timezone = (string) config('polls.display_timezone');

        return $query
            ->where('pr.poll_id', $poll->id)
            ->where('pr.is_excluded', false)
            ->when($filters['link'], fn (Builder $q, int $linkId) => $q->where('pr.short_link_id', $linkId))
            ->when($filters['from'], fn (Builder $q, string $from) => $q->where('pr.submitted_at', '>=', Carbon::parse($from, $timezone)->startOfDay()->utc()))
            ->when($filters['to'], fn (Builder $q, string $to) => $q->where('pr.submitted_at', '<=', Carbon::parse($to, $timezone)->endOfDay()->utc()));
    }

    /**
     * Последние N текстовых ответов на каждый вопрос — одним запросом
     * с оконной функцией ROW_NUMBER() (MySQL 8).
     *
     * @param  array{link: ?int, from: ?string, to: ?string}  $filters
     * @return Collection<int|string, Collection<int, object>>
     */
    private function latestTexts(Poll $poll, array $filters): Collection
    {
        $ranked = $this->answers($poll, $filters)
            ->whereNotNull('ra.text_value')
            ->selectRaw('ra.question_id, ra.text_value, pr.submitted_at,
                ROW_NUMBER() OVER (PARTITION BY ra.question_id ORDER BY pr.submitted_at DESC, ra.id DESC) AS row_num');

        return DB::query()
            ->fromSub($ranked, 'ranked')
            ->where('row_num', '<=', self::LATEST_TEXTS)
            ->orderBy('question_id')
            ->orderBy('row_num')
            ->get()
            ->groupBy('question_id');
    }

    /**
     * @param  Collection<int|string, mixed>  $optionCounts
     * @return list<OptionStats>
     */
    private function singleOptions(Question $question, Collection $optionCounts, int $answered): array
    {
        $counts = $question->options->map(fn ($option): int => (int) ($optionCounts[$option->id] ?? 0))->values()->all();
        $percents = self::largestRemainder($counts, $answered);

        return $question->options->values()->map(fn ($option, int $index): array => [
            'id' => $option->id,
            'text' => $option->text,
            'count' => $counts[$index],
            'percent' => $percents[$index],
        ])->all();
    }

    /**
     * Процент — от числа ответивших на вопрос, поэтому сумма может превышать 100.
     *
     * @param  Collection<int|string, mixed>  $optionCounts
     * @return list<OptionStats>
     */
    private function multipleOptions(Question $question, Collection $optionCounts, int $answered): array
    {
        return $question->options->map(function ($option) use ($optionCounts, $answered): array {
            $count = (int) ($optionCounts[$option->id] ?? 0);

            return [
                'id' => $option->id,
                'text' => $option->text,
                'count' => $count,
                'percent' => $answered > 0 ? (int) round($count * 100 / $answered) : 0,
            ];
        })->values()->all();
    }

    /**
     * Среднее и медиана считаются по сгруппированному распределению (не более 10 строк),
     * а не по отдельным ответам.
     *
     * @param  Collection<int, object>  $rows  строки {scale_value, total}
     * @return array{scale_max: int, average: ?float, median: int|float|null, distribution: array<string, int>}
     */
    private function scale(Question $question, Collection $rows): array
    {
        $distribution = [];
        for ($value = 1; $value <= $question->scale_max; $value++) {
            $distribution[(string) $value] = 0;
        }
        foreach ($rows as $row) {
            $distribution[(string) $row->scale_value] = (int) $row->total;
        }

        $total = array_sum($distribution);
        if ($total === 0) {
            return ['scale_max' => $question->scale_max, 'average' => null, 'median' => null, 'distribution' => $distribution];
        }

        $sum = 0;
        foreach ($distribution as $value => $count) {
            $sum += (int) $value * $count;
        }

        // Медиана: значение в середине упорядоченного ряда; при чётном числе — среднее двух средних.
        $lower = $this->valueAtPosition($distribution, intdiv($total + 1, 2));
        $upper = $this->valueAtPosition($distribution, intdiv($total, 2) + 1);
        $median = ($lower + $upper) / 2;

        return [
            'scale_max' => $question->scale_max,
            'average' => round($sum / $total, 2),
            'median' => $median == (int) $median ? (int) $median : $median,
            'distribution' => $distribution,
        ];
    }

    /**
     * Значение шкалы на позиции N (с 1) в упорядоченном ряду ответов.
     *
     * @param  array<string, int>  $distribution
     */
    private function valueAtPosition(array $distribution, int $position): int
    {
        $seen = 0;
        foreach ($distribution as $value => $count) {
            $seen += $count;
            if ($seen >= $position) {
                return (int) $value;
            }
        }

        return (int) array_key_last($distribution);
    }
}
