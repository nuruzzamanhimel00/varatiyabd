<?php

namespace App\Models;

use Database\Factories\PropertyAttributeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $property_id
 * @property int $definition_id
 * @property string $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['property_id', 'definition_id', 'value'])]
class PropertyAttribute extends Model
{
    /** @use HasFactory<PropertyAttributeFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<PropertyAttributeDefinition, $this>
     */
    public function definition(): BelongsTo
    {
        return $this->belongsTo(PropertyAttributeDefinition::class, 'definition_id');
    }
}
