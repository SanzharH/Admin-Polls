<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Database\Factories\PollResponseFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Завершённое прохождение опроса.
 *
 * Mass assignment не используется: все поля заполняет сервис прохождения
 * из серверных данных, поэтому fillable пуст.
 */
#[ObservedBy(AuditObserver::class)]
class PollResponse extends Model
{
    /** @use HasFactory<PollResponseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'duration_seconds' => 'integer',
            'is_suspicious' => 'boolean',
            'is_excluded' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Poll, $this>
     */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    /**
     * Ссылка может быть удалена (мягко) — её код и название всё равно нужны.
     *
     * @return BelongsTo<ShortLink, $this>
     */
    public function shortLink(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class)->withTrashed();
    }

    /**
     * @return HasMany<ResponseAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(ResponseAnswer::class);
    }

    /**
     * Длительность в формате мм:сс.
     */
    public function formattedDuration(): string
    {
        return sprintf('%02d:%02d', intdiv($this->duration_seconds, 60), $this->duration_seconds % 60);
    }
}
