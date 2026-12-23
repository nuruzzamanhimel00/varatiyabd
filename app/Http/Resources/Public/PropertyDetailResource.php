<?php

namespace App\Http\Resources\Public;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyImage;
use App\Support\Locale;
use App\Support\PropertyUrl;
use App\Support\SellerUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything the public details page shows. Deliberately excludes the
 * owner's id, phone, WhatsApp number and email: contact goes through the
 * Wave 2 contact actions.
 */
class PropertyDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Property $property */
        $property = $this->resource;

        [$attributes, $amenities] = $this->attributesAndAmenities($property);

        return [
            'id' => $property->id,
            'slug' => PropertyUrl::segment($property),
            'title' => $property->title,
            'description' => $property->description,
            'is_rented' => $property->status === PropertyStatus::Rented,
            'category' => [
                'name' => Localized::name($property->category),
                'subcategory' => Localized::name($property->subcategory),
            ],
            'monthly_rent' => $property->monthly_rent,
            'advance_rent' => $property->advance_rent,
            'security_deposit' => $property->security_deposit,
            'service_charge' => $property->service_charge,
            'utility_bill' => $property->utility_bill,
            'other_charges' => $property->other_charges,
            'size_sqft' => $property->size_sqft,
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'balcony' => $property->balcony,
            'floor_number' => $property->floor_number,
            'total_floors' => $property->total_floors,
            'furnishing' => $property->furnishing?->value,
            'tenant_type' => $property->tenant_type?->value,
            'has_parking' => $property->has_parking,
            'has_lift' => $property->has_lift,
            'available_from' => $property->available_from?->toDateString(),
            'published_at' => $property->published_at?->toIso8601String(),
            'updated_at' => $property->updated_at?->toIso8601String(),
            'location' => [
                'label' => PropertyCardResource::locationLabel($property),
                'full_address' => $property->full_address,
                'road_address' => $property->road_address,
                'division' => Localized::name($property->division),
                'district' => Localized::name($property->district),
                'upazila' => Localized::name($property->upazila),
                'area' => Localized::name($property->area),
            ],
            'coordinates' => $property->latitude !== null && $property->longitude !== null
                ? ['lat' => $property->latitude, 'lng' => $property->longitude]
                : null,
            'images' => $property->images->map(fn (PropertyImage $image): array => [
                'id' => $image->id,
                'url' => Localized::fileUrl($image->webp_path ?? $image->path),
                'thumb_url' => Localized::fileUrl($image->thumb_path),
                'alt' => $image->alt_text ?: $property->title,
                'width' => $image->width,
                'height' => $image->height,
            ])->values()->all(),
            'attributes' => $attributes,
            'amenities' => $amenities,
            'seller' => [
                'name' => $property->owner?->name,
                'avatar_url' => Localized::fileUrl($property->owner?->avatar_path),
                'member_since' => $property->owner?->created_at?->toIso8601String(),
                'is_verified' => $property->owner?->isAdminVerified() ?? false,
                'verification' => $property->owner === null ? null : SellerProfileResource::verification($property->owner),
                'profile_url' => $property->owner === null ? null : SellerUrl::url($property->owner, false),
            ],
            'breadcrumbs' => $this->breadcrumbs($property),
        ];
    }

    /**
     * Category specific attributes, split into plain facts and yes/no amenities.
     *
     * @return array{0: list<array{label: string, value: string}>, 1: list<string>}
     */
    private function attributesAndAmenities(Property $property): array
    {
        $attributes = [];
        $amenities = [];

        $values = $property->attributeValues
            ->filter(fn (PropertyAttribute $value): bool => $value->definition !== null
                && $value->definition->is_active
                && $value->definition->appliesToSubcategory($property->subcategory_id))
            ->sortBy(fn (PropertyAttribute $value): int => $value->definition->sort_order ?? 0);

        foreach ($values as $value) {
            $label = Localized::pick($value->definition->label_bn, $value->definition->label_en) ?? $value->definition->key;

            if ($value->definition->type === 'boolean') {
                if (filter_var($value->value, FILTER_VALIDATE_BOOLEAN)) {
                    $amenities[] = $label;
                }

                continue;
            }

            if (trim($value->value) !== '') {
                $attributes[] = ['label' => $label, 'value' => $this->displayValue($value)];
            }
        }

        return [$attributes, $amenities];
    }

    /**
     * Select attributes store the option key; show the option's label in the current locale.
     */
    private function displayValue(PropertyAttribute $value): string
    {
        if ($value->definition->type !== 'select') {
            return $value->value;
        }

        foreach ((array) $value->definition->options as $option) {
            if (is_array($option) && ($option['value'] ?? null) === $value->value) {
                return Localized::pick($option['label_bn'] ?? null, $option['label_en'] ?? null) ?? $value->value;
            }
        }

        return $value->value;
    }

    /**
     * Category and location links for the breadcrumb trail (Home and Properties are added by the page).
     *
     * @return list<array{label: string, url: string}>
     */
    private function breadcrumbs(Property $property): array
    {
        $crumbs = [];

        if ($property->category !== null) {
            $crumbs[] = [
                'label' => Localized::name($property->category) ?? '',
                'url' => Locale::route('categories.show', ['category' => $property->category->slug], false),
            ];
        }

        foreach (['division', 'district', 'upazila', 'area'] as $kind) {
            $location = $property->{$kind};

            if ($location !== null) {
                $crumbs[] = [
                    'label' => Localized::name($location) ?? '',
                    'url' => Locale::route('locations.show', ['kind' => $kind, 'slug' => $location->slug], false),
                ];
            }
        }

        return $crumbs;
    }
}
