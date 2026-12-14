<?php

namespace App\Models;

use App\Enums\PollStatus;
use App\Observers\AuditObserver;
use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Опрос.
 *
 * status и created_by не входят в fillable: статус меняется только через сервис
 * с проверкой допустимых переходов, автор — только из текущего пользователя.
 */
#[ObservedBy(AuditObserver::class)]
#[Fillable(['category_id', 'title', 'description', 'starts_at', 'ends_at', 'auto_publish'])]
class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'auto_publish' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PollStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'auto_publish' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    /**
     * @return HasMany<ShortLink, $this>
     */
    public function shortLinks(): HasMany
    {
        return $this->hasMany(ShortLink::class);
    }

    /**
     * @return HasMany<PollResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(PollResponse::class);
    }

    public function isDraft(): bool
    {
        return $this->status === PollStatus::Draft;
    }

    public function isPublished(): bool
    {
        return $this->status === PollStatus::Published;
    }

    public function isClosed(): bool
    {
        return $this->status === PollStatus::Closed;
    }
}
