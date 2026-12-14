<?php

namespace App\Services;

use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Копирование опроса: новый черновик «<заголовок> (копия)», «(копия 2)», «(копия 3)»…
 * Копируются вопросы и варианты; короткие ссылки и ответы не копируются.
 */
class PollCopyService
{
    private const MAX_TITLE_LENGTH = 255;

    public function copy(Poll $source, User $author): Poll
    {
        return DB::transaction(function () use ($source, $author): Poll {
            $source->loadMissing('questions.options');

            $copy = new Poll([
                'category_id' => $source->category_id,
                'title' => $this->copyTitle($source->title),
                'description' => $source->description,
                'starts_at' => $source->starts_at,
                'ends_at' => $source->ends_at,
                'auto_publish' => false,
            ]);
            $copy->status = PollStatus::Draft;
            $copy->created_by = $author->id;
            $copy->save();

            foreach ($source->questions as $question) {
                $newQuestion = $copy->questions()->create([
                    'type' => $question->type,
                    'text' => $question->text,
                    'is_required' => $question->is_required,
                    'position' => $question->position,
                    'min_choices' => $question->min_choices,
                    'max_choices' => $question->max_choices,
                    'scale_max' => $question->scale_max,
                ]);

                foreach ($question->options as $option) {
                    $newQuestion->options()->create(['text' => $option->text, 'position' => $option->position]);
                }
            }

            return $copy;
        });
    }

    /**
     * Первый свободный заголовок среди «X (копия)», «X (копия 2)», …
     * Занятые заголовки выбираются одним запросом (с учётом удалённых опросов).
     */
    public function copyTitle(string $title): string
    {
        $base = $title;

        // Заголовок копии не должен превысить 255 символов.
        $reserve = mb_strlen(' (копия 999)');
        if (mb_strlen($base) + $reserve > self::MAX_TITLE_LENGTH) {
            $base = rtrim(Str::substr($base, 0, self::MAX_TITLE_LENGTH - $reserve));
        }

        $prefix = $base.' (копия';
        $taken = Poll::withTrashed()
            ->where('title', 'like', str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix).'%')
            ->pluck('title')
            ->map(fn (string $existing) => mb_strtolower($existing))
            ->flip();

        $candidate = $base.' (копия)';
        for ($number = 2; $taken->has(mb_strtolower($candidate)); $number++) {
            $candidate = "{$base} (копия {$number})";
        }

        return $candidate;
    }
}
