<?php

namespace App\Services;

use App\Enums\PollStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Poll;
use App\Models\User;
use App\Support\AuditContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Автоматические переходы статусов по расписанию (вариант G).
 *
 * - Опубликованный опрос, у которого наступила дата окончания, закрывается.
 * - Черновик с включённой автопубликацией публикуется, когда наступает дата начала,
 *   если период ещё не закончился и опрос проходит те же проверки, что и ручная публикация.
 *
 * Все изменения выполняются от имени пользователя «system» и попадают в журнал.
 * Каждый опрос обрабатывается в своей транзакции с блокировкой строки и повторной
 * проверкой условий, поэтому параллельное действие администратора (или второй
 * экземпляр команды) не приводит к двойному переходу.
 *
 * @phpstan-type ScheduleResult array{closed: list<int>, published: list<int>, skipped: array<int, string>}
 */
class PollScheduleService
{
    public function __construct(
        private PollStatusService $statuses,
        private AuditContext $audit,
    ) {}

    /**
     * @return ScheduleResult
     */
    public function run(User $system): array
    {
        return $this->audit->actAs($system, fn (): array => [
            'closed' => $this->closeExpired(),
            ...$this->publishScheduled(),
        ]);
    }

    /**
     * @return list<int>
     */
    private function closeExpired(): array
    {
        $closed = [];

        foreach ($this->candidateIds(Poll::query()->where('status', PollStatus::Published)->where('ends_at', '<=', now())) as $pollId) {
            $done = DB::transaction(function () use ($pollId): bool {
                $poll = Poll::query()->lockForUpdate()->find($pollId);
                if ($poll === null || ! $poll->isPublished() || $poll->ends_at === null || $poll->ends_at->isFuture()) {
                    return false;
                }

                $this->statuses->close($poll);

                return true;
            });

            if ($done) {
                $closed[] = $pollId;
            }
        }

        return $closed;
    }

    /**
     * @return array{published: list<int>, skipped: array<int, string>}
     */
    private function publishScheduled(): array
    {
        $published = [];
        $skipped = [];

        $query = Poll::query()
            ->where('status', PollStatus::Draft)
            ->where('auto_publish', true)
            ->where('starts_at', '<=', now());

        foreach ($this->candidateIds($query) as $pollId) {
            $result = DB::transaction(function () use ($pollId): ?string {
                $poll = Poll::query()->lockForUpdate()->find($pollId);
                if ($poll === null || ! $poll->isDraft() || ! $poll->auto_publish || $poll->starts_at === null || $poll->starts_at->isFuture()) {
                    return 'условия изменились';
                }

                if ($poll->ends_at !== null && ! $poll->ends_at->isFuture()) {
                    // Период уже прошёл: публикация сразу закрыла бы опрос. Оставляем черновиком.
                    return 'период проведения уже завершён';
                }

                try {
                    $this->statuses->publish($poll);
                } catch (DomainRuleException $exception) {
                    return $exception->getMessage();
                }

                return null;
            });

            if ($result === null) {
                $published[] = $pollId;
            } else {
                $skipped[$pollId] = $result;
            }
        }

        return ['published' => $published, 'skipped' => $skipped];
    }

    /**
     * ID кандидатов одним запросом; сами опросы перечитываются под блокировкой.
     *
     * @param  Builder<Poll>  $query
     * @return list<int>
     */
    private function candidateIds(Builder $query): array
    {
        return $query->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }
}
