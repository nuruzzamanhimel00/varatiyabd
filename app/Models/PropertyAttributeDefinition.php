<?php

namespace App\Models;

use Database\Factories\PropertyAttributeDefinitionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $category_id
 * @property string $key
 * @property string $label_bn
 * @property string $label_en
 * @property string $type
 * @property array<int|string, mixed>|null $options
 * @property bool $is_required
 * @property bool $is_filterable
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'category_id',
    'key',
    'label_bn',
    'label_en',
    'type',
    'options',
    'is_required',
    'is_filterable',
    'sort_order',
    'is_active',
])]
class PropertyAttributeDefinition extends Model
{
    /** @use HasFactory<PropertyAttributeDefinitionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
            'is_filterable' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Limit the query to active definitions.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('is_active'), true);
    }

    /**
     * Whether the definition applies to listings of the subcategory: true for
     * an unscoped definition, otherwise only for its own subcategories.
     * Loads the `subcategories` relation when it is not loaded yet.
     */
    public function appliesToSubcategory(?int $subcategoryId): bool
    {
        $scoped = $this->subcategories->modelKeys();

        return $scoped === [] || ($subcategoryId !== null && in_array($subcategoryId, $scoped, true));
    }

    /**
     * @return BelongsTo<PropertyCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PropertyCategory::class, 'category_id');
    }

    /**
     * Subcategories the definition is limited to; none means the whole category.
     *
     * @return BelongsToMany<PropertySubcategory, $this>
     */
    public function subcategories(): BelongsToMany
    {
        return $this->belongsToMany(PropertySubcategory::class, 'property_attribute_definition_subcategory', 'definition_id', 'subcategory_id');
    }

    /**
     * @return HasMany<PropertyAttribute, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(PropertyAttribute::class, 'definition_id');
    }
}
