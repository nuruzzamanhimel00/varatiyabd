<?php

namespace App\Models;

use App\Enums\VisitParty;
use App\Enums\VisitStatus;
use Carbon\CarbonImmutable;
use Database\Factories\VisitRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A buyer's request to see a listing in person (SRS 12). Coordination only:
 * no booking, no payment, no agreement.
 *
 * @property int $id
 * @property int $property_id
 * @property int $buyer_id
 * @property int $seller_id
 * @property CarbonImmutable $preferred_date
 * @property string $preferred_time
 * @property string|null $message
 * @property string|null $buyer_phone
 * @property VisitStatus $status
 * @property CarbonImmutable|null $suggested_date
 * @property string|null $suggested_time
 * @property string|null $seller_note
 * @property CarbonImmutable|null $responded_at
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'property_id',
    'buyer_id',
    'seller_id',
    'preferred_date',
    'preferred_time',
    'message',
    'buyer_phone',
    'status',
    'suggested_date',
    'suggested_time',
    'seller_note',
    'responded_at',
    'completed_at',
    'cancelled_at',
])]
class VisitRequest extends Model
{
    /** @use HasFactory<VisitRequestFactory> */
    use HasFactory;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VisitStatus::class,
            'preferred_date' => 'date:Y-m-d',
            'suggested_date' => 'date:Y-m-d',
            'responded_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * Which side of this request the user is on, or null for anyone else.
     */
    public function partyOf(User $user): ?VisitParty
    {
        return match ($user->getKey()) {
            $this->seller_id => VisitParty::Seller,
            $this->buyer_id => VisitParty::Buyer,
            default => null,
        };
    }
}
