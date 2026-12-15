<?php

namespace App\Http\Resources;

use App\Models\Poll;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Статистика опроса в фиксированном формате API (п. 9 ТЗ).
 *
 * Общие поля вопроса: id, type, text, answered. Дальше по типу:
 * single/multiple — options[id, text, count, percent];
 * scale — average, median, distribution{"значение": количество};
 * text — latest (последние 10 ответов, сначала новые).
 *
 * @property-read array{poll: Poll, stats: array{responses_count: int, questions: list<array<string, mixed>>}} $resource
 */
class PollStatsResource extends JsonResource
{
    /**
     * Без обёртки "data": структура ответа задана в ТЗ.
     *
     * @var string|null
     */
    public static $wrap = null;

    /**
     * Кириллица в ответе — как есть, без \uXXXX.
     */
    public function jsonOptions(): int
    {
        return JSON_UNESCAPED_UNICODE;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        ['poll' => $poll, 'stats' => $stats] = $this->resource;

        return [
            'poll' => [
                'id' => $poll->id,
                'title' => $poll->title,
                'status' => $poll->status->value,
                'responses_count' => $stats['responses_count'],
            ],
            'questions' => array_map($this->question(...), $stats['questions']),
        ];
    }

    /**
     * @param  array<string, mixed>  $question
     * @return array<string, mixed>
     */
    private function question(array $question): array
    {
        $common = [
            'id' => $question['id'],
            'type' => $question['type'],
            'text' => $question['text'],
            'answered' => $question['answered'],
        ];

        return $common + match ($question['type']) {
            'single', 'multiple' => ['options' => $question['options']],
            'scale' => [
                'average' => $question['average'],
                'median' => $question['median'],
                // Объект даже при пустой шкале: ключи — значения шкалы.
                'distribution' => (object) $question['distribution'],
            ],
            'text' => ['latest' => array_column($question['latest'], 'text')],
        };
    }
}
