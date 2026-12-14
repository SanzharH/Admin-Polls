<?php

namespace App\Models;

use Database\Factories\ShortLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Короткая ссылка на прохождение опроса.
 *
 * code, poll_id, is_active не входят в fillable: код генерирует сервис,
 * активность меняется отдельными действиями.
 */
#[Fillable(['title', 'max_responses', 'expires_at'])]
class ShortLink extends Model
{
    /** @use HasFactory<ShortLinkFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_responses' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Poll, $this>
     */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    /**
     * @return HasMany<LinkVisit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(LinkVisit::class);
    }

    /**
     * @return HasMany<PollResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(PollResponse::class);
    }

    public function url(): string
    {
        return url('/'.$this->code);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
