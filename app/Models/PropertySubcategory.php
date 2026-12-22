<?php

namespace App\Models;

use App\Models\Concerns\HasActiveOrdering;
use Database\Factories\PropertySubcategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $category_id
 * @property string $name_bn
 * @property string $name_en
 * @property string $slug
 * @property string|null $icon
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['category_id', 'name_bn', 'name_en', 'slug', 'icon', 'is_active', 'sort_order'])]
class PropertySubcategory extends Model
{
    /** @use HasFactory<PropertySubcategoryFactory> */
    use HasActiveOrdering, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PropertyCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PropertyCategory::class, 'category_id');
    }

    /**
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'subcategory_id');
    }

    /**
     * Attribute definitions scoped to this subcategory.
     *
     * @return BelongsToMany<PropertyAttributeDefinition, $this>
     */
    public function scopedAttributeDefinitions(): BelongsToMany
    {
        return $this->belongsToMany(PropertyAttributeDefinition::class, 'property_attribute_definition_subcategory', 'subcategory_id', 'definition_id');
    }
}
