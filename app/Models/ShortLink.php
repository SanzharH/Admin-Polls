<?php

namespace App\Models;

use App\Enums\ShortLinkState;
use App\Observers\AuditObserver;
use Database\Factories\ShortLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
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
#[ObservedBy(AuditObserver::class)]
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

    /**
     * Количество прохождений: из withCount('responses'), если он загружен.
     */
    public function completionsCount(): int
    {
        return $this->responses_count ?? $this->responses()->count();
    }

    public function isLimitReached(): bool
    {
        return $this->max_responses !== null && $this->completionsCount() >= $this->max_responses;
    }

    /**
     * Сколько прохождений ещё осталось; null — лимита нет.
     */
    public function remainingResponses(): ?int
    {
        return $this->max_responses === null ? null : max(0, $this->max_responses - $this->completionsCount());
    }

    /**
     * Конверсия «прохождения / переходы» в процентах с одним знаком; null — переходов не было.
     */
    public function conversionPercent(): ?string
    {
        $visits = $this->visits_count ?? $this->visits()->count();

        return $visits === 0 ? null : number_format($this->completionsCount() / $visits * 100, 1, ',', '');
    }

    /**
     * Состояние для списка: неактивность важнее срока, срок важнее лимита.
     */
    public function state(): ShortLinkState
    {
        return match (true) {
            ! $this->is_active => ShortLinkState::Inactive,
            $this->isExpired() => ShortLinkState::Expired,
            $this->isLimitReached() => ShortLinkState::LimitReached,
            default => ShortLinkState::Active,
        };
    }
}
