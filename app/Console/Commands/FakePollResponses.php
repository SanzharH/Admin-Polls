<?php

namespace App\Console\Commands;

use App\Enums\QuestionType;
use App\Models\FormToken;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use App\Services\ShortLinkService;
use Faker\Generator;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Генерация тестовых прохождений опроса (для проверки списка, статистики и экспорта).
 *
 * Данные вставляются пачками по BATCH_SIZE прохождений (multi-row INSERT),
 * поэтому 50 000 прохождений создаются за десятки секунд при небольшом расходе памяти.
 * Ответы всегда корректны для своих вопросов; лимиты ссылок и проверки доступа не применяются.
 */
class FakePollResponses extends Command
{
    private const BATCH_SIZE = 500;

    /**
     * @var string
     */
    protected $signature = 'polls:fake-responses
                            {poll : ID опроса}
                            {count : Сколько прохождений создать}';

    /**
     * @var string
     */
    protected $description = 'Создать тестовые прохождения опроса со случайными корректными ответами';

    public function handle(ShortLinkService $links, Generator $faker): int
    {
        $poll = Poll::withTrashed()->find($this->argument('poll'));
        $count = filter_var($this->argument('count'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1_000_000]]);

        if ($poll === null) {
            $this->error('Опрос не найден.');

            return self::FAILURE;
        }

        if ($count === false) {
            $this->error('count — целое число от 1 до 1 000 000.');

            return self::FAILURE;
        }

        $questions = $poll->questions()->with('options')->get();
        if ($questions->isEmpty()) {
            $this->error('В опросе нет вопросов.');

            return self::FAILURE;
        }

        $link = $poll->shortLinks()->first()
            ?? $links->create($poll, ['title' => 'Тестовые данные', 'max_responses' => null, 'expires_at' => null], null);

        $bar = $this->output->createProgressBar($count);
        $created = 0;

        while ($created < $count) {
            $size = min(self::BATCH_SIZE, $count - $created);
            DB::transaction(fn () => $this->insertBatch($poll, $link, $questions, $size, $faker));
            $created += $size;
            $bar->advance($size);
        }

        $bar->finish();
        $this->newLine();
        $this->info("Создано прохождений: {$count} (опрос №{$poll->id}, ссылка {$link->code}).");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, Question>  $questions
     */
    private function insertBatch(Poll $poll, ShortLink $link, Collection $questions, int $size, Generator $faker): void
    {
        $threshold = (int) config('polls.suspicious_seconds_per_question') * $questions->count();
        $tokens = [];
        $responses = [];

        for ($i = 0; $i < $size; $i++) {
            $submittedAt = now()->subSeconds(random_int(0, 30 * 24 * 3600));
            // ~5% прохождений — подозрительно быстрые.
            $duration = random_int(1, 100) <= 5 ? random_int(1, max(1, $threshold - 1)) : random_int($threshold, 900);
            $startedAt = $submittedAt->copy()->subSeconds($duration);
            $visitorId = (string) Str::uuid();
            $token = bin2hex(random_bytes(32));

            $tokens[] = [
                'short_link_id' => $link->id,
                'token' => $token,
                'visitor_id' => $visitorId,
                'issued_at' => $startedAt,
                'used_at' => $submittedAt,
            ];
            $responses[$token] = [
                'poll_id' => $poll->id,
                'short_link_id' => $link->id,
                'visitor_id' => $visitorId,
                'ip_address' => $faker->ipv4(),
                'user_agent' => $faker->userAgent(),
                'started_at' => $startedAt,
                'submitted_at' => $submittedAt,
                'duration_seconds' => $duration,
                'is_suspicious' => $duration < $threshold,
                'is_excluded' => false,
                'created_at' => $submittedAt,
                'updated_at' => $submittedAt,
            ];
        }

        FormToken::insert($tokens);
        $tokenIds = FormToken::whereIn('token', array_keys($responses))->pluck('id', 'token');

        foreach ($responses as $token => &$response) {
            $response['form_token_id'] = $tokenIds[$token];
        }
        unset($response);

        PollResponse::insert(array_values($responses));
        $responseIds = PollResponse::whereIn('form_token_id', $tokenIds->values())->pluck('id');

        $answers = [];
        foreach ($responseIds as $responseId) {
            foreach ($questions as $question) {
                array_push($answers, ...$this->answerRows($responseId, $question, $faker));
            }
        }

        foreach (array_chunk($answers, 2000) as $chunk) {
            ResponseAnswer::insert($chunk);
        }
    }

    /**
     * Случайный корректный ответ на вопрос; необязательные иногда пропускаются.
     *
     * @return list<array<string, mixed>>
     */
    private function answerRows(int $responseId, Question $question, Generator $faker): array
    {
        if (! $question->is_required && random_int(1, 100) <= 25) {
            return [];
        }

        $base = [
            'poll_response_id' => $responseId,
            'question_id' => $question->id,
            'question_text' => $question->text,
            'question_option_id' => null,
            'option_text' => null,
            'scale_value' => null,
            'text_value' => null,
        ];

        $options = match ($question->type) {
            QuestionType::Single => $question->options->random(1),
            QuestionType::Multiple => $question->options->random(random_int($question->min_choices, $question->max_choices)),
            default => null,
        };

        if ($options !== null) {
            return $options->map(fn ($option) => array_merge($base, [
                'question_option_id' => $option->id,
                'option_text' => $option->text,
            ]))->all();
        }

        return [array_merge($base, $question->type === QuestionType::Scale
            ? ['scale_value' => random_int(1, $question->scale_max)]
            : ['text_value' => $faker->realText(random_int(20, 200))])];
    }
}
