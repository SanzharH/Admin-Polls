<?php

namespace App\Services;

use App\Enums\PollStatus;
use App\Models\Poll;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Построение списков опросов: активные (с фильтрами) и удалённые.
 */
class PollListService
{
    /**
     * @param  array{category: ?int, status: ?PollStatus, search: ?string, sort: string, direction: string}  $filters
     * @return LengthAwarePaginator<int, Poll>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = $this->baseQuery(Poll::query())
            ->when($filters['category'], fn (Builder $q, int $id) => $q->where('category_id', $id))
            ->when($filters['status'], fn (Builder $q, PollStatus $status) => $q->where('status', $status))
            ->when($filters['search'], fn (Builder $q, string $search) => $q->where(
                'title',
                'like',
                '%'.$this->escapeLike($search).'%',
            ));

        // Имя столбца сортировки берётся только из белого списка (PollIndexRequest::SORTS).
        $query->orderBy($filters['sort'], $filters['direction'])->orderBy('id', $filters['direction']);

        // withQueryString(): ссылки пагинации сохраняют все фильтры.
        return $query->paginate((int) config('polls.per_page.polls'))->withQueryString();
    }

    /**
     * @return LengthAwarePaginator<int, Poll>
     */
    public function paginateDeleted(): LengthAwarePaginator
    {
        return $this->baseQuery(Poll::onlyTrashed())
            ->orderByDesc('deleted_at')
            ->paginate((int) config('polls.per_page.polls'))
            ->withQueryString();
    }

    /**
     * Мягкое удаление. Короткие ссылки удалённого опроса перестают работать (410),
     * ответы и статистика остаются доступны для просмотра.
     */
    public function delete(Poll $poll): void
    {
        $poll->delete();
    }

    /**
     * Категория подгружается одним запросом, количество ответов — подзапросом (без N+1).
     *
     * @param  Builder<Poll>  $query
     * @return Builder<Poll>
     */
    private function baseQuery(Builder $query): Builder
    {
        return $query->with('category')->withCount('responses');
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
