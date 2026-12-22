<?php

namespace App\Models;

use App\Enums\Furnishing;
use App\Enums\PropertyStatus;
use App\Enums\TenantType;
use App\Enums\UserStatus;
use App\Observers\PropertySitemapObserver;
use App\Services\PropertyImageService;
use Carbon\CarbonImmutable;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Money columns are whole taka stored as unsigned integers.
 *
 * @property int $id
 * @property int $user_id
 * @property int $category_id
 * @property int|null $subcategory_id
 * @property string $title
 * @property string $slug
 * @property string $description
 * @property int|null $size_sqft
 * @property int $monthly_rent
 * @property int|null $advance_rent
 * @property int|null $security_deposit
 * @property int|null $service_charge
 * @property int|null $utility_bill
 * @property int|null $other_charges
 * @property string $rent_type
 * @property CarbonImmutable|null $available_from
 * @property PropertyStatus $status
 * @property int $division_id
 * @property int $district_id
 * @property int|null $city_id
 * @property int|null $upazila_id
 * @property int|null $area_id
 * @property string|null $road_address
 * @property string $full_address
 * @property float|null $latitude
 * @property float|null $longitude
 * @property string|null $contact_phone
 * @property string|null $whatsapp_number
 * @property bool $show_phone
 * @property int|null $bedrooms
 * @property int|null $bathrooms
 * @property int|null $balcony
 * @property int|null $floor_number
 * @property int|null $total_floors
 * @property Furnishing|null $furnishing
 * @property TenantType|null $tenant_type
 * @property bool $has_parking
 * @property bool $has_lift
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $approved_at
 * @property int|null $approved_by
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $rented_at
 * @property string|null $rejection_reason
 * @property int $views_count
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[ObservedBy([PropertySitemapObserver::class])]
#[Fillable([
    'category_id',
    'subcategory_id',
    'title',
    'slug',
    'description',
    'size_sqft',
    'monthly_rent',
    'advance_rent',
    'security_deposit',
    'service_charge',
    'utility_bill',
    'other_charges',
    'rent_type',
    'available_from',
    'division_id',
    'district_id',
    'city_id',
    'upazila_id',
    'area_id',
    'road_address',
    'full_address',
    'latitude',
    'longitude',
    'contact_phone',
    'whatsapp_number',
    'show_phone',
    'bedrooms',
    'bathrooms',
    'balcony',
    'floor_number',
    'total_floors',
    'furnishing',
    'tenant_type',
    'has_parking',
    'has_lift',
])]
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Remove the listing's stored photos when it is permanently deleted
     * (soft deletes keep them so a listing can still be restored).
     */
    protected static function booted(): void
    {
        static::forceDeleted(function (Property $property): void {
            app(PropertyImageService::class)->purgeFiles($property);
        });
    }

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'rent_type' => 'monthly',
        'show_phone' => true,
        'has_parking' => false,
        'has_lift' => false,
        'views_count' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'size_sqft' => 'integer',
            'monthly_rent' => 'integer',
            'advance_rent' => 'integer',
            'security_deposit' => 'integer',
            'service_charge' => 'integer',
            'utility_bill' => 'integer',
            'other_charges' => 'integer',
            'available_from' => 'date',
            'status' => PropertyStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'show_phone' => 'boolean',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'balcony' => 'integer',
            'floor_number' => 'integer',
            'total_floors' => 'integer',
            'furnishing' => Furnishing::class,
            'tenant_type' => TenantType::class,
            'has_parking' => 'boolean',
            'has_lift' => 'boolean',
            'published_at' => 'datetime',
            'approved_at' => 'datetime',
            'expires_at' => 'datetime',
            'rented_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    /**
     * Limit the query to listings the public may see: approved, not expired,
     * owned by an approved account, and not soft deleted.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where($query->qualifyColumn('status'), PropertyStatus::Approved->value)
            ->where(function (Builder $query): void {
                $query->whereNull($query->qualifyColumn('expires_at'))
                    ->orWhere($query->qualifyColumn('expires_at'), '>', now());
            })
            ->whereIn($query->qualifyColumn('user_id'), User::query()
                ->select('id')
                ->where('status', UserStatus::Approved->value));
    }

    /**
     * Limit the query to listings inside a map bounding box.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithinBounds(Builder $query, float $minLat, float $maxLat, float $minLng, float $maxLng): Builder
    {
        return $query
            ->whereBetween($query->qualifyColumn('latitude'), [$minLat, $maxLat])
            ->whereBetween($query->qualifyColumn('longitude'), [$minLng, $maxLng]);
    }

    /**
     * Whether the listing's expiry date has passed.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return BelongsTo<PropertyCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PropertyCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<PropertySubcategory, $this>
     */
    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(PropertySubcategory::class, 'subcategory_id');
    }

    /**
     * @return BelongsTo<Division, $this>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * @return BelongsTo<Upazila, $this>
     */
    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return HasMany<PropertyImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<PropertyImage, $this>
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(PropertyImage::class)->where('is_cover', true);
    }

    /**
     * @return HasMany<PropertyAttribute, $this>
     */
    public function attributeValues(): HasMany
    {
        return $this->hasMany(PropertyAttribute::class);
    }

    /**
     * @return HasMany<PropertyStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(PropertyStatusHistory::class);
    }

    /**
     * @return HasMany<PropertyView, $this>
     */
    public function views(): HasMany
    {
        return $this->hasMany(PropertyView::class);
    }

    /**
     * @return HasMany<Favourite, $this>
     */
    public function favourites(): HasMany
    {
        return $this->hasMany(Favourite::class);
    }

    /**
     * @return HasMany<Inquiry, $this>
     */
    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    /**
     * @return HasMany<PropertyReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(PropertyReport::class);
    }
}
