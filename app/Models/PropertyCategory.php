<?php

namespace App\Models;

use App\Models\Concerns\HasActiveOrdering;
use Database\Factories\PropertyCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name_bn
 * @property string $name_en
 * @property string $slug
 * @property string|null $icon
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name_bn', 'name_en', 'slug', 'icon', 'is_active', 'sort_order'])]
class PropertyCategory extends Model
{
    /** @use HasFactory<PropertyCategoryFactory> */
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
     * @return HasMany<PropertySubcategory, $this>
     */
    public function subcategories(): HasMany
    {
        return $this->hasMany(PropertySubcategory::class, 'category_id');
    }

    /**
     * @return HasMany<PropertyAttributeDefinition, $this>
     */
    public function attributeDefinitions(): HasMany
    {
        return $this->hasMany(PropertyAttributeDefinition::class, 'category_id');
    }

    /**
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'category_id');
    }
}
