<?php

namespace Database\Seeders;

use App\Enums\PollStatus;
use App\Enums\QuestionType;
use App\Models\Category;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Опросы с вопросами и вариантами из media/polls.json.
 * Даты в файле заданы в UTC (суффикс Z) и сохраняются в UTC.
 */
class PollSeeder extends Seeder
{
    public function run(): void
    {
        $polls = File::json(base_path('media/polls.json'), JSON_THROW_ON_ERROR);
        $categoryIds = Category::pluck('id', 'title');
        $adminId = User::where('login', 'admin')->value('id');

        DB::transaction(function () use ($polls, $categoryIds, $adminId): void {
            foreach ($polls as $data) {
                $this->createPoll($data, $categoryIds[$data['category']], $adminId);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createPoll(array $data, int $categoryId, ?int $adminId): void
    {
        $poll = new Poll([
            'category_id' => $categoryId,
            'title' => $data['title'],
            'description' => $data['description'],
            'starts_at' => $this->parseUtc($data['starts_at']),
            'ends_at' => $this->parseUtc($data['ends_at']),
        ]);
        $poll->status = PollStatus::from($data['status']);
        $poll->created_by = $adminId;
        $poll->save();

        foreach ($data['questions'] as $index => $questionData) {
            $type = QuestionType::from($questionData['type']);

            $question = $poll->questions()->create([
                'type' => $type,
                'text' => $questionData['text'],
                'is_required' => $questionData['required'],
                'position' => $index + 1,
                'min_choices' => $questionData['min_choices'] ?? null,
                'max_choices' => $questionData['max_choices'] ?? null,
                'scale_max' => $questionData['scale_max'] ?? null,
            ]);

            if ($type->hasOptions()) {
                foreach ($questionData['options'] as $optionIndex => $text) {
                    $question->options()->create([
                        'text' => $text,
                        'position' => $optionIndex + 1,
                    ]);
                }
            }
        }
    }

    private function parseUtc(?string $value): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value)->utc();
    }
}
