<?php

namespace App\Services;

use App\Exceptions\PollUnavailableException;
use App\Models\FormToken;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use App\Support\DisplayTime;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Доступ к опросу по короткой ссылке: проверки, учёт переходов, выдача формы.
 */
class PublicPollService
{
    /**
     * Ссылка по коду вместе с опросом — включая удалённые, чтобы отличить 404 от 410.
     *
     * @throws NotFoundHttpException
     */
    public function findLink(string $code): ShortLink
    {
        $link = ShortLink::withTrashed()
            ->with(['poll' => fn ($query) => $query->withTrashed()->with('category')])
            ->where('code', $code)
            ->first();

        if ($link === null) {
            throw new NotFoundHttpException;
        }

        return $link;
    }

    /**
     * Проверки строго в порядке из ТЗ; первая не пройденная определяет ответ.
     *
     *  1. 404 — опрос в черновике (неизвестный код отсекает findLink);
     *  2. 410 — ссылка или опрос удалены;
     *  3. 403 — ссылка деактивирована или истёк её срок;
     *  4. 403 — опрос закрыт или вне периода проведения;
     *  5. 403 — исчерпан лимит прохождений ссылки;
     *  6. 200 — этот браузер уже прошёл опрос по этой ссылке.
     *
     * @throws PollUnavailableException
     */
    public function ensureCanAnswer(ShortLink $link, string $visitorId): void
    {
        $poll = $link->poll;

        if ($poll->isDraft()) {
            throw new NotFoundHttpException;
        }

        if ($link->trashed() || $poll->trashed()) {
            throw PollUnavailableException::gone();
        }

        if (! $link->is_active || $link->isExpired()) {
            throw PollUnavailableException::invalidLink();
        }

        $this->ensureRunning($poll);

        // Считается запросом, а не из загруженного счётчика: при отправке
        // проверка выполняется под блокировкой строки ссылки и должна видеть свежие данные.
        if ($link->max_responses !== null && $link->responses()->count() >= $link->max_responses) {
            throw PollUnavailableException::limitReached();
        }

        if ($this->hasPassed($link, $visitorId)) {
            throw PollUnavailableException::alreadyPassed();
        }
    }

    /**
     * Переход учитывается один раз за N минут для одного браузера.
     */
    public function recordVisit(ShortLink $link, string $visitorId, ?string $ipAddress): void
    {
        $since = now()->subMinutes((int) config('polls.visit_dedupe_minutes'));

        $isRepeated = $link->visits()
            ->where('visitor_id', $visitorId)
            ->where('visited_at', '>=', $since)
            ->exists();

        if (! $isRepeated) {
            $link->visits()->create([
                'visitor_id' => $visitorId,
                'ip_address' => $ipAddress,
                'visited_at' => now(),
            ]);
        }
    }

    /**
     * Одноразовый токен формы. Момент выдачи фиксируется на сервере —
     * по нему считается длительность прохождения.
     */
    public function issueFormToken(ShortLink $link, string $visitorId): FormToken
    {
        $token = new FormToken([
            'token' => bin2hex(random_bytes(32)),
            'visitor_id' => $visitorId,
            'issued_at' => now(),
        ]);
        $token->short_link_id = $link->id;
        $token->save();

        return $token;
    }

    /**
     * @throws PollUnavailableException
     */
    private function ensureRunning(Poll $poll): void
    {
        if ($poll->isClosed()) {
            throw PollUnavailableException::notRunning();
        }

        if ($poll->starts_at !== null && $poll->starts_at->isFuture()) {
            throw PollUnavailableException::notRunning(
                'Опрос начнётся '.DisplayTime::format($poll->starts_at).' ('.DisplayTime::timezone().').'
            );
        }

        if ($poll->ends_at !== null && ! $poll->ends_at->isFuture()) {
            throw PollUnavailableException::notRunning('Период проведения опроса завершён.');
        }
    }

    private function hasPassed(ShortLink $link, string $visitorId): bool
    {
        return PollResponse::where('short_link_id', $link->id)
            ->where('visitor_id', $visitorId)
            ->exists();
    }
}
