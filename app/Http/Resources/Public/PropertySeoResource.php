<?php

namespace App\Http\Resources\Public;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Support\PropertyUrl;
use Illuminate\Support\Str;

/**
 * SEO metadata and schema.org JSON-LD for a listing's details page. The
 * structured data only repeats what the page shows.
 */
final class PropertySeoResource
{
    /**
     * @return array{title: string, description: string, canonical: string, robots: string, image: string|null, type: string, alternates: list<array{hreflang: string, href: string}>, json_ld: array<string, mixed>|null}
     */
    public static function make(Property $property): array
    {
        $rented = $property->status === PropertyStatus::Rented;
        $image = $property->images->first();
        $imageUrl = $image === null ? null : Localized::fileUrl($image->webp_path ?? $image->path);
        $location = PropertyCardResource::locationLabel($property);

        $description = Str::limit(trim((string) preg_replace('/\s+/u', ' ', strip_tags($property->description))), 155);

        return PageSeo::make(
            title: PageSeo::title($location === '' ? $property->title : "{$property->title} - {$location}"),
            description: $description,
            routeName: 'properties.show',
            routeParameters: ['property' => PropertyUrl::segment($property)],
            noindex: $rented,
            image: $imageUrl,
            jsonLd: $rented ? null : self::jsonLd($property, $location, $description),
            type: 'article',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function jsonLd(Property $property, string $location, string $description): array
    {
        $images = $property->images->map(fn ($image): ?string => Localized::fileUrl($image->webp_path ?? $image->path))
            ->filter()
            ->map(fn (string $path): string => url($path))
            ->values()
            ->all();

        $about = array_filter([
            '@type' => 'Accommodation',
            'name' => $property->title,
            'floorSize' => $property->size_sqft === null ? null : [
                '@type' => 'QuantitativeValue',
                'value' => $property->size_sqft,
                'unitCode' => 'FTK',
            ],
            'numberOfBedrooms' => $property->bedrooms,
            'numberOfBathroomsTotal' => $property->bathrooms,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $property->full_address,
                'addressLocality' => Localized::name($property->district) ?? $location,
                'addressCountry' => 'BD',
            ],
            'geo' => $property->latitude === null || $property->longitude === null ? null : [
                '@type' => 'GeoCoordinates',
                'latitude' => $property->latitude,
                'longitude' => $property->longitude,
            ],
        ], fn (mixed $value): bool => $value !== null);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateListing',
            'name' => $property->title,
            'url' => PropertyUrl::url($property),
            'description' => $description,
            'datePosted' => $property->published_at?->toDateString(),
            'image' => $images === [] ? null : $images,
            'about' => $about,
            'offers' => [
                '@type' => 'Offer',
                'price' => $property->monthly_rent,
                'priceCurrency' => 'BDT',
                'availability' => 'https://schema.org/InStock',
                'priceSpecification' => [
                    '@type' => 'UnitPriceSpecification',
                    'price' => $property->monthly_rent,
                    'priceCurrency' => 'BDT',
                    'unitCode' => 'MON',
                ],
            ],
        ], fn (mixed $value): bool => $value !== null);
    }
}
