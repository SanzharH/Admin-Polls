<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Запись журнала действий. Только добавление: изменить или удалить запись
 * средствами приложения нельзя.
 */
#[WithoutTimestamps]
class AuditLog extends Model
{
    public const ACTION_CREATED = 'created';

    public const ACTION_UPDATED = 'updated';

    public const ACTION_DELETED = 'deleted';

    /**
     * Сущности журнала (entity_type — короткое имя класса модели) и их названия.
     *
     * @var array<string, string>
     */
    public const ENTITY_LABELS = [
        'Category' => 'Категория',
        'Poll' => 'Опрос',
        'Question' => 'Вопрос',
        'QuestionOption' => 'Вариант ответа',
        'ShortLink' => 'Короткая ссылка',
        'PollResponse' => 'Прохождение',
        'ApiToken' => 'API-токен',
    ];

    /**
     * @var array<string, string>
     */
    public const ACTION_LABELS = [
        self::ACTION_CREATED => 'Создание',
        self::ACTION_UPDATED => 'Изменение',
        self::ACTION_DELETED => 'Удаление',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Записи журнала нельзя изменять.'));
        static::deleting(fn () => throw new LogicException('Записи журнала нельзя удалять.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function entityLabel(): string
    {
        return self::ENTITY_LABELS[$this->entity_type] ?? $this->entity_type;
    }

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
