<?php

namespace App\Models;

use App\Enums\PropertyStatus;
use Database\Factories\PropertyStatusHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only record of a listing's status changes.
 *
 * @property int $id
 * @property int $property_id
 * @property PropertyStatus|null $from_status
 * @property PropertyStatus $to_status
 * @property int|null $changed_by
 * @property string|null $note
 * @property bool $is_internal
 * @property Carbon|null $created_at
 */
#[Fillable(['property_id', 'from_status', 'to_status', 'changed_by', 'note', 'is_internal'])]
class PropertyStatusHistory extends Model
{
    /** @use HasFactory<PropertyStatusHistoryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_internal' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => PropertyStatus::class,
            'to_status' => PropertyStatus::class,
            'is_internal' => 'boolean',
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
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
