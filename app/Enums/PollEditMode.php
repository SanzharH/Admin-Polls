<?php

namespace App\Enums;

/**
 * Что можно менять в опросе в зависимости от его состояния.
 */
enum PollEditMode: string
{
    /** Черновик: можно всё. */
    case Full = 'full';

    /** Опубликован или закрыт, ответов нет: тексты, порядок вопросов, заголовок, описание, категория, период. */
    case StructureLocked = 'structure_locked';

    /** Есть хотя бы один ответ: только заголовок, описание, период, тексты вопросов и вариантов. */
    case Answered = 'answered';

    public function description(): string
    {
        return match ($this) {
            self::Full => 'Черновик: можно добавлять и удалять вопросы и варианты, менять типы, параметры и порядок.',
            self::StructureLocked => 'Опрос опубликован или закрыт: можно менять заголовок, описание, категорию, период, тексты вопросов и вариантов и порядок вопросов. Состав вопросов и вариантов, типы и их параметры менять нельзя.',
            self::Answered => 'По опросу есть ответы: можно менять только заголовок, описание, период и тексты вопросов и вариантов.',
        };
    }

    public function canChangeStructure(): bool
    {
        return $this === self::Full;
    }

    public function canReorderQuestions(): bool
    {
        return $this !== self::Answered;
    }

    public function canChangeCategory(): bool
    {
        return $this !== self::Answered;
    }
}
