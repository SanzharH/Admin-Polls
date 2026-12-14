<?php

namespace App\Services;

use App\Exceptions\PollUnavailableException;
use App\Models\FormToken;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ShortLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Сохранение прохождения опроса.
 */
class PollSubmissionService
{
    public function __construct(private PublicPollService $access) {}

    /**
     * Всё выполняется в одной транзакции под блокировкой строки ссылки (SELECT … FOR UPDATE):
     * параллельные отправки по одной ссылке выстраиваются в очередь, поэтому
     * лимит прохождений не может быть превышен, а одна форма — сохранена дважды.
     *
     * @param  list<array{question: Question, option_ids: list<int>, scale: ?int, text: ?string}>  $answers
     * @param  int  $questionsCount  количество вопросов опроса — для порога «подозрительно быстро»
     *
     * @throws PollUnavailableException
     * @throws ValidationException
     */
    public function submit(
        ShortLink $link,
        string $formToken,
        string $visitorId,
        array $answers,
        int $questionsCount,
        string $ipAddress,
        ?string $userAgent,
    ): PollResponse {
        return DB::transaction(function () use ($link, $formToken, $visitorId, $answers, $questionsCount, $ipAddress, $userAgent): PollResponse {
            $locked = ShortLink::withTrashed()
                ->with(['poll' => fn ($query) => $query->withTrashed()])
                ->whereKey($link->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Повторная проверка под блокировкой: за время заполнения формы
            // ссылку могли отключить, а лимит — исчерпать.
            $this->access->ensureCanAnswer($locked, $visitorId);

            $token = FormToken::where('token', $formToken)
                ->where('short_link_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($token === null || $token->used_at !== null || $token->visitor_id !== $visitorId) {
                throw ValidationException::withMessages([
                    'form' => 'Форма устарела. Страница обновлена — заполните, пожалуйста, ответы ещё раз.',
                ]);
            }

            $now = now();
            $duration = (int) floor($token->issued_at->diffInSeconds($now, true));
            $threshold = (int) config('polls.suspicious_seconds_per_question') * $questionsCount;

            $response = new PollResponse;
            $response->forceFill([
                'poll_id' => $locked->poll_id,
                'short_link_id' => $locked->id,
                'form_token_id' => $token->id,
                'visitor_id' => $visitorId,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 1000),
                'started_at' => $token->issued_at,
                'submitted_at' => $now,
                'duration_seconds' => $duration,
                'is_suspicious' => $duration < $threshold,
            ])->save();

            $this->storeAnswers($response, $answers);

            $token->used_at = $now;
            $token->save();

            return $response;
        });
    }

    /**
     * Ответы сохраняются одним INSERT. Тексты вопроса и варианта копируются (снимок):
     * последующая правка опроса не меняет уже полученные ответы.
     *
     * @param  list<array{question: Question, option_ids: list<int>, scale: ?int, text: ?string}>  $answers
     */
    private function storeAnswers(PollResponse $response, array $answers): void
    {
        $rows = [];
        foreach ($answers as $answer) {
            $question = $answer['question'];
            $base = [
                'poll_response_id' => $response->id,
                'question_id' => $question->id,
                'question_text' => $question->text,
                'question_option_id' => null,
                'option_text' => null,
                'scale_value' => $answer['scale'],
                'text_value' => $answer['text'],
            ];

            if ($answer['option_ids'] === []) {
                $rows[] = $base;

                continue;
            }

            foreach ($answer['option_ids'] as $optionId) {
                $rows[] = array_merge($base, [
                    'question_option_id' => $optionId,
                    'option_text' => $question->options->firstWhere('id', $optionId)->text,
                ]);
            }
        }

        if ($rows !== []) {
            $response->answers()->insert($rows);
        }
    }
}
