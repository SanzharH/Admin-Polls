<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Support\DisplayTime;
use Illuminate\Database\Eloquent\Collection;

/**
 * Выгрузка ответов в CSV для Excel: UTF-8 с BOM, разделитель «;»,
 * одна строка — одно прохождение, по колонке на вопрос.
 *
 * Данные читаются порциями по CHUNK_SIZE прохождений (chunkById) и сразу пишутся
 * в поток ответа, поэтому расход памяти не зависит от количества прохождений.
 * Ответы порции читаются одним запросом как простые строки (toBase), без создания
 * моделей Eloquent: на 50 000 прохождений это сотни тысяч строк.
 */
class ResponseCsvExporter
{
    public const CHUNK_SIZE = 500;

    private const DELIMITER = ';';

    public function __construct(private ResponseQueryService $responses) {}

    /**
     * @param  resource  $output
     * @param  array{link: ?int, from: ?string, to: ?string, suspicious: bool}  $filters
     */
    public function write($output, Poll $poll, array $filters): void
    {
        $questions = $poll->questions()->get();

        fwrite($output, "\xEF\xBB\xBF");
        $this->writeRow($output, $this->header($questions));

        $this->responses->query($poll, $filters)
            ->with('shortLink')
            ->chunkById(self::CHUNK_SIZE, function (Collection $chunk) use ($output, $questions): void {
                $answers = $this->answersByResponse($chunk->modelKeys());
                foreach ($chunk as $response) {
                    $this->writeRow($output, $this->row($response, $questions, $answers[$response->id] ?? []));
                }
                // Явно отдаём накопленное клиенту, чтобы вывод не копился в буфере.
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            });
    }

    /**
     * @param  Collection<int, Question>  $questions
     * @return list<string>
     */
    private function header(Collection $questions): array
    {
        $columns = ['№', 'Дата и время ('.DisplayTime::timezone().')', 'Ссылка', 'Код ссылки', 'IP', 'User-Agent',
            'Длительность (мм:сс)', 'Подозрительно', 'Исключён'];

        foreach ($questions as $index => $question) {
            $columns[] = ($index + 1).'. '.$question->text;
        }

        return $columns;
    }

    /**
     * Ответы порции прохождений: [id прохождения][id вопроса] => список значений.
     *
     * @param  list<int>  $responseIds
     * @return array<int, array<int, list<string>>>
     */
    private function answersByResponse(array $responseIds): array
    {
        $grouped = [];

        ResponseAnswer::query()
            ->toBase()
            ->whereIn('poll_response_id', $responseIds)
            ->orderBy('id')
            ->get(['poll_response_id', 'question_id', 'option_text', 'scale_value', 'text_value'])
            ->each(function (object $answer) use (&$grouped): void {
                $grouped[$answer->poll_response_id][$answer->question_id][] =
                    (string) ($answer->option_text ?? $answer->scale_value ?? $answer->text_value);
            });

        return $grouped;
    }

    /**
     * @param  Collection<int, Question>  $questions
     * @param  array<int, list<string>>  $answers  значения ответов прохождения по id вопроса
     * @return list<string>
     */
    private function row(PollResponse $response, Collection $questions, array $answers): array
    {

        $row = [
            (string) $response->id,
            DisplayTime::format($response->submitted_at, 'd.m.Y H:i:s'),
            $response->shortLink->title.($response->shortLink->trashed() ? ' (удалена)' : ''),
            $response->shortLink->code,
            $response->ip_address,
            (string) $response->user_agent,
            $response->formattedDuration(),
            $response->is_suspicious ? 'да' : 'нет',
            $response->is_excluded ? 'да' : 'нет',
        ];

        // Для «нескольких вариантов» значений несколько — они объединяются через « | ».
        foreach ($questions as $question) {
            $row[] = implode(' | ', $answers[$question->id] ?? []);
        }

        return $row;
    }

    /**
     * @param  resource  $output
     * @param  list<string>  $cells
     */
    private function writeRow($output, array $cells): void
    {
        fputcsv($output, array_map($this->protectFromFormula(...), $cells), self::DELIMITER, '"', '');
    }

    /**
     * Защита от CSV-инъекций: Excel выполняет ячейки, начинающиеся с = + - @,
     * как формулы. Такие значения (их пишут участники) экранируются апострофом.
     */
    private function protectFromFormula(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
