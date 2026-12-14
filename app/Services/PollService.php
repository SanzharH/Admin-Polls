<?php

namespace App\Services;

use App\Enums\PollEditMode;
use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Создание и редактирование опроса вместе с вопросами и вариантами.
 *
 * Всё сохраняется в одной транзакции: при ошибке на любом шаге
 * в БД не остаётся частично созданного или частично изменённого опроса.
 *
 * Формат $data — см. PollRequest::pollData().
 */
class PollService
{
    /**
     * Что разрешено менять в опросе в его текущем состоянии.
     */
    public function editMode(Poll $poll): PollEditMode
    {
        if ($poll->status === PollStatus::Draft) {
            return PollEditMode::Full;
        }

        return $poll->responses()->exists() ? PollEditMode::Answered : PollEditMode::StructureLocked;
    }

    /**
     * Новый опрос всегда создаётся черновиком.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $author): Poll
    {
        return DB::transaction(function () use ($data, $author): Poll {
            $poll = new Poll([
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'auto_publish' => $data['auto_publish'],
            ]);
            $poll->status = PollStatus::Draft;
            $poll->created_by = $author->id;
            $poll->save();

            foreach ($data['questions'] as $index => $questionData) {
                $this->createQuestion($poll, $questionData, $index + 1);
            }

            return $poll;
        });
    }

    /**
     * Правила режима уже проверены в PollRequest; здесь сервис дополнительно
     * не трогает то, что режим менять не позволяет.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Poll $poll, array $data): Poll
    {
        $mode = $this->editMode($poll);

        return DB::transaction(function () use ($poll, $data, $mode): Poll {
            $poll->fill([
                'title' => $data['title'],
                'description' => $data['description'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
            ]);

            if ($mode->canChangeCategory()) {
                $poll->category_id = $data['category_id'];
            }

            if ($poll->isDraft()) {
                $poll->auto_publish = $data['auto_publish'];
            }

            $poll->save();

            $mode->canChangeStructure()
                ? $this->syncQuestions($poll, $data['questions'])
                : $this->updateQuestionTexts($poll, $data['questions'], $mode->canReorderQuestions());

            return $poll;
        });
    }

    /**
     * Черновик: добавление, удаление, изменение вопросов и вариантов.
     *
     * @param  list<array<string, mixed>>  $questions
     */
    private function syncQuestions(Poll $poll, array $questions): void
    {
        $existing = $poll->questions()->with('options')->get()->keyBy('id');
        $keptIds = array_filter(array_column($questions, 'id'));

        // Удалённые из формы вопросы (их варианты удаляются каскадом в БД).
        $poll->questions()->whereNotIn('id', $keptIds)->delete();

        foreach ($questions as $index => $questionData) {
            $question = $questionData['id'] !== null ? $existing->get($questionData['id']) : null;

            if ($question === null) {
                $this->createQuestion($poll, $questionData, $index + 1);

                continue;
            }

            $question->fill($this->questionAttributes($questionData, $index + 1))->save();
            $this->syncOptions($question, $questionData['type']->hasOptions() ? $questionData['options'] : [], true);
        }
    }

    /**
     * Опубликованный/закрытый опрос: только тексты и (если можно) порядок вопросов.
     *
     * @param  list<array<string, mixed>>  $questions
     */
    private function updateQuestionTexts(Poll $poll, array $questions, bool $canReorder): void
    {
        $existing = $poll->questions()->with('options')->get()->keyBy('id');

        foreach ($questions as $index => $questionData) {
            /** @var Question $question */
            $question = $existing->get($questionData['id']);
            $question->text = $questionData['text'];

            if ($canReorder) {
                $question->position = $index + 1;
            }

            $question->save();
            $this->syncOptions($question, $questionData['options'], false);
        }
    }

    /**
     * @param  array<string, mixed>  $questionData
     */
    private function createQuestion(Poll $poll, array $questionData, int $position): Question
    {
        /** @var Question $question */
        $question = $poll->questions()->create($this->questionAttributes($questionData, $position));

        foreach ($questionData['options'] as $optionIndex => $option) {
            $question->options()->create(['text' => $option['text'], 'position' => $optionIndex + 1]);
        }

        return $question;
    }

    /**
     * @param  array<string, mixed>  $questionData
     * @return array<string, mixed>
     */
    private function questionAttributes(array $questionData, int $position): array
    {
        return [
            'type' => $questionData['type'],
            'text' => $questionData['text'],
            'is_required' => $questionData['is_required'],
            'position' => $position,
            'min_choices' => $questionData['min_choices'],
            'max_choices' => $questionData['max_choices'],
            'scale_max' => $questionData['scale_max'],
        ];
    }

    /**
     * Синхронизация вариантов вопроса.
     *
     * Уникальный индекс (question_id, text) не позволяет напрямую поменять местами
     * тексты двух вариантов, поэтому изменённые тексты обновляются в два шага
     * через временные уникальные значения.
     *
     * @param  list<array{id: ?int, text: string}>  $options
     */
    private function syncOptions(Question $question, array $options, bool $canChangeStructure): void
    {
        $existing = $question->options->keyBy('id');

        if ($canChangeStructure) {
            $keptIds = array_filter(array_column($options, 'id'));
            $question->options()->whereNotIn('id', $keptIds)->delete();
        }

        // Шаг 1: изменённым текстам — временное значение (напрямую, без событий модели,
        // чтобы в журнал попало только итоговое изменение «старый текст → новый текст»).
        foreach ($options as $option) {
            $current = $option['id'] !== null ? $existing->get($option['id']) : null;
            if ($current !== null && $current->text !== $option['text']) {
                $question->options()->whereKey($current->id)->update(['text' => '__tmp__'.$current->id]);
            }
        }

        // Шаг 2: итоговые тексты, позиции и новые варианты.
        foreach ($options as $index => $option) {
            $current = $option['id'] !== null ? $existing->get($option['id']) : null;

            if ($current !== null) {
                $current->text = $option['text'];
                if ($canChangeStructure) {
                    $current->position = $index + 1;
                }
                $current->save();
            } elseif ($canChangeStructure) {
                $question->options()->create(['text' => $option['text'], 'position' => $index + 1]);
            }
        }
    }
}
