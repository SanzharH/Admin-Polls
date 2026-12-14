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

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
