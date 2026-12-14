<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Models\User;
use App\Support\ShortCodeGenerator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

/**
 * Создание и управление короткими ссылками опроса.
 */
class ShortLinkService
{
    public function __construct(private ShortCodeGenerator $codes) {}

    /**
     * Создаёт ссылку с уникальным случайным кодом.
     *
     * Уникальность гарантирует уникальный индекс short_links.code: при совпадении
     * кода вставка падает, и делается новая попытка — не более N раз.
     * Предварительная проверка «есть ли такой код» не используется: между проверкой
     * и вставкой код мог бы занять параллельный запрос.
     *
     * @param  array{title: string, max_responses: ?int, expires_at: ?Carbon}  $data
     *
     * @throws DomainRuleException
     */
    public function create(Poll $poll, array $data, ?User $author): ShortLink
    {
        $attempts = (int) config('polls.short_link.max_attempts');

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $link = new ShortLink($data);
            $link->poll_id = $poll->id;
            $link->code = $this->codes->generate();
            $link->created_by = $author?->id;

            try {
                $link->save();

                return $link;
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new DomainRuleException("Не удалось создать ссылку: за {$attempts} попыток не найден свободный код. Попробуйте ещё раз.");
    }

    public function setActive(ShortLink $link, bool $isActive): void
    {
        $link->is_active = $isActive;
        $link->save();
    }

    /**
     * Мягкое удаление: ответы, пришедшие по ссылке, и её код остаются в базе.
     */
    public function delete(ShortLink $link): void
    {
        $link->delete();
    }

    /**
     * Ссылки опроса со счётчиками переходов и прохождений — одним запросом.
     *
     * @return Collection<int, ShortLink>
     */
    public function listForPoll(Poll $poll): Collection
    {
        return $poll->shortLinks()
            ->withCount(['visits', 'responses'])
            ->latest('id')
            ->get();
    }
}
