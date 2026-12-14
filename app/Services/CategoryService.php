<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Category;
use App\Models\Poll;
use App\Support\RussianPlural;
use Illuminate\Database\QueryException;

class CategoryService
{
    public function create(string $title): Category
    {
        return Category::create(['title' => $title]);
    }

    public function update(Category $category, string $title): Category
    {
        $category->update(['title' => $title]);

        return $category;
    }

    /**
     * Удаляет категорию, только если в ней нет ни одного опроса, включая мягко удалённые.
     * То же ограничение продублировано в БД внешним ключом polls.category_id ON DELETE RESTRICT.
     *
     * @throws DomainRuleException
     */
    public function delete(Category $category): void
    {
        $pollsCount = Poll::withTrashed()->where('category_id', $category->id)->count();

        if ($pollsCount > 0) {
            throw new DomainRuleException(sprintf(
                'Нельзя удалить категорию «%s»: в ней %s (с учётом удалённых).',
                $category->title,
                RussianPlural::format($pollsCount, ['опрос', 'опроса', 'опросов']),
            ));
        }

        try {
            $category->delete();
        } catch (QueryException $exception) {
            // Опрос мог появиться между проверкой и удалением — сработал RESTRICT в БД.
            throw new DomainRuleException('Нельзя удалить категорию: в ней есть опросы.', previous: $exception);
        }
    }
}
