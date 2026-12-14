<?php

namespace App\Enums;

enum QuestionType: string
{
    case Single = 'single';
    case Multiple = 'multiple';
    case Scale = 'scale';
    case Text = 'text';

    public function label(): string
    {
        return match ($this) {
            self::Single => 'Один вариант',
            self::Multiple => 'Несколько вариантов',
            self::Scale => 'Шкала',
            self::Text => 'Свободный ответ',
        };
    }

    /**
     * Тип вопроса требует вариантов ответа.
     */
    public function hasOptions(): bool
    {
        return $this === self::Single || $this === self::Multiple;
    }
}
