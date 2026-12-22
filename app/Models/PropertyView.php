<?php

namespace App\Models;

use Database\Factories\PropertyViewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One recorded page view. `visitor_hash` is a hash, never a raw IP address.
 *
 * @property int $id
 * @property int $property_id
 * @property int|null $user_id
 * @property string|null $visitor_hash
 * @property Carbon $viewed_at
 */
#[Fillable(['property_id', 'user_id', 'visitor_hash', 'viewed_at'])]
class PropertyView extends Model
{
    /** @use HasFactory<PropertyViewFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
