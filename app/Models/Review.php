<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Observers\ReviewObserver;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A reviewer's rating and written review of a seller (SRS 16), always tied
 * to the inquiry or visit request that made them eligible. Plain text only.
 *
 * @property int $id
 * @property int $reviewer_id
 * @property int $seller_id
 * @property int|null $property_id
 * @property int|null $inquiry_id
 * @property int|null $visit_request_id
 * @property int $rating
 * @property string|null $title
 * @property string $body
 * @property string $locale
 * @property ReviewStatus $status
 * @property int|null $moderated_by
 * @property Carbon|null $moderated_at
 * @property string|null $moderation_note
 * @property Carbon|null $published_at
 * @property string|null $seller_reply
 * @property Carbon|null $seller_replied_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'reviewer_id',
    'seller_id',
    'property_id',
    'inquiry_id',
    'visit_request_id',
    'rating',
    'title',
    'body',
    'locale',
    'status',
    'moderated_by',
    'moderated_at',
    'moderation_note',
    'published_at',
    'seller_reply',
    'seller_replied_at',
])]
#[ObservedBy(ReviewObserver::class)]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    public const MIN_RATING = 1;

    public const MAX_RATING = 5;

    public const BODY_MAX = 1500;

    public const TITLE_MAX = 120;

    public const REPLY_MAX = 1000;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'locale' => 'bn',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'status' => ReviewStatus::class,
            'moderated_at' => 'datetime',
            'published_at' => 'datetime',
            'seller_replied_at' => 'datetime',
        ];
    }

    /**
     * Reviews the public may see.
     *
     * @param  Builder<Review>  $query
     * @return Builder<Review>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('reviews.status', ReviewStatus::Approved->value);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<Inquiry, $this>
     */
    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    /**
     * @return BelongsTo<VisitRequest, $this>
     */
    public function visitRequest(): BelongsTo
    {
        return $this->belongsTo(VisitRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    /**
     * @return HasMany<ReviewReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(ReviewReport::class);
    }
}
