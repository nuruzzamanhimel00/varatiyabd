<?php

namespace App\Models;

use App\Services\Search\PropertyFilters;
use Carbon\CarbonImmutable;
use Database\Factories\SavedSearchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's stored public search (SRS 11.2).
 *
 * `criteria` only ever holds the normalised public filter parameters (see
 * {@see PropertyFilters::toQuery()} without `sort`), so it can be replayed
 * through the same search code the public pages use.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $source
 * @property array<string, string|int|float> $criteria
 * @property string $criteria_hash
 * @property bool $notify
 * @property CarbonImmutable|null $last_checked_at
 * @property CarbonImmutable|null $last_notified_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['user_id', 'name', 'source', 'criteria', 'criteria_hash', 'notify', 'last_checked_at', 'last_notified_at'])]
class SavedSearch extends Model
{
    /** @use HasFactory<SavedSearchFactory> */
    use HasFactory;

    /** Most saved searches one account may keep. */
    public const MAX_PER_USER = 20;

    /** Minimum hours between two digest notifications for one saved search. */
    public const NOTIFY_INTERVAL_HOURS = 6;

    public const SOURCE_LIST = 'list';

    public const SOURCE_MAP = 'map';

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'source' => self::SOURCE_LIST,
        'notify' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'criteria' => 'array',
            'notify' => 'boolean',
            'last_checked_at' => 'datetime',
            'last_notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Root-relative public URL that reproduces this search.
     */
    public function path(): string
    {
        $base = $this->source === self::SOURCE_MAP ? '/map-search' : '/properties';

        return $this->criteria === [] ? $base : $base.'?'.http_build_query($this->criteria);
    }
}
