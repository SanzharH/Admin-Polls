<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ResponseAnswer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Выборка прохождений опроса — общая для списка и экспорта CSV.
 */
class ResponseQueryService
{
    /**
     * @param  array{link: ?int, from: ?string, to: ?string, suspicious: bool}  $filters
     * @return Builder<PollResponse>
     */
    public function query(Poll $poll, array $filters): Builder
    {
        $timezone = (string) config('polls.display_timezone');

        return PollResponse::query()
            ->where('poll_id', $poll->id)
            ->when($filters['link'], fn (Builder $query, int $linkId) => $query->where('short_link_id', $linkId))
            // Границы дня считаются в часовом поясе варианта и переводятся в UTC.
            ->when($filters['from'], fn (Builder $query, string $from) => $query->where(
                'submitted_at', '>=', Carbon::parse($from, $timezone)->startOfDay()->utc()
            ))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->where(
                'submitted_at', '<=', Carbon::parse($to, $timezone)->endOfDay()->utc()
            ))
            ->when($filters['suspicious'], fn (Builder $query) => $query->where('is_suspicious', true));
    }

    /**
     * @param  array{link: ?int, from: ?string, to: ?string, suspicious: bool}  $filters
     * @return LengthAwarePaginator<int, PollResponse>
     */
    public function paginate(Poll $poll, array $filters): LengthAwarePaginator
    {
        return $this->query($poll, $filters)
            ->with(['shortLink', 'answers'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate((int) config('polls.per_page.responses'))
            ->withQueryString();
    }

    /**
     * Ответ на вопрос одной строкой: для нескольких вариантов — через « | ».
     * Используются тексты-снимки, сохранённые в момент прохождения.
     *
     * @param  Collection<int, ResponseAnswer>  $answers  ответы прохождения на этот вопрос
     */
    public function formatAnswer(Question $question, Collection $answers): string
    {
        if ($answers->isEmpty()) {
            return '';
        }

        return match ($question->type) {
            QuestionType::Single, QuestionType::Multiple => $answers->pluck('option_text')->implode(' | '),
            QuestionType::Scale => (string) $answers->first()->scale_value,
            QuestionType::Text => (string) $answers->first()->text_value,
        };
    }
}
