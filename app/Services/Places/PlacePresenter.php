<?php

namespace App\Services\Places;

use App\Enums\PlaceSource;
use App\Models\Area;
use App\Models\District;
use App\Models\Place;
use App\Models\Upazila;

/**
 * Array shapes the place pages and the autocomplete send to the browser.
 * Never includes the submitter's contact details.
 */
final class PlacePresenter
{
    /**
     * A row of the admin list or the member's own list.
     *
     * @return array<string, mixed>
     */
    public function row(Place $place): array
    {
        $place->loadMissing(['area:id,name_bn,name_en', 'upazila:id,name_bn,name_en', 'district:id,name_bn,name_en', 'submitter:id,name', 'verifier:id,name']);

        return [
            'id' => $place->getKey(),
            'name_bn' => $place->name_bn,
            'name_en' => $place->name_en,
            'category' => $place->category->value,
            'address' => $place->address,
            'latitude' => $place->latitude,
            'longitude' => $place->longitude,
            'status' => $place->status->value,
            'source' => $place->source->value,
            'is_public' => $place->is_public,
            'rejection_reason' => $place->rejection_reason,
            'submitted_by' => $place->submitter?->name,
            'verified_by' => $place->verifier?->name,
            'verified_at' => $place->verified_at?->toIso8601String(),
            'created_at' => $place->created_at?->toIso8601String(),
            'updated_at' => $place->updated_at?->toIso8601String(),
            'location' => $this->location($place),
        ];
    }

    /**
     * Everything the admin form needs, with the location chain resolved to a division.
     *
     * @return array<string, mixed>
     */
    public function form(Place $place): array
    {
        $place->loadMissing(['district:id,division_id']);

        return [
            ...$this->row($place),
            'source_note' => $place->source_note,
            'submitter_note' => $place->submitter_note,
            'division_id' => $place->district?->division_id,
            'district_id' => $place->district_id,
            'upazila_id' => $place->upazila_id,
            'area_id' => $place->area_id,
            'is_user_submitted' => $place->source === PlaceSource::UserSubmitted,
        ];
    }

    /**
     * @param  array{place: Place, distance_m: int, reason: string}  $duplicate
     * @return array<string, mixed>
     */
    public function duplicate(array $duplicate): array
    {
        $place = $duplicate['place'];

        return [
            'id' => $place->getKey(),
            'name_bn' => $place->name_bn,
            'name_en' => $place->name_en,
            'category' => $place->category->value,
            'status' => $place->status->value,
            'distance_m' => $duplicate['distance_m'],
            'reason' => $duplicate['reason'],
        ];
    }

    /**
     * An autocomplete suggestion (public data only).
     *
     * @return array<string, mixed>
     */
    public function suggestion(Place $place): array
    {
        return [
            'id' => $place->getKey(),
            'slug' => $place->slug,
            'name_bn' => $place->name_bn,
            'name_en' => $place->name_en,
            'category' => $place->category->value,
            'latitude' => $place->latitude,
            'longitude' => $place->longitude,
            'location' => $this->location($place),
        ];
    }

    /**
     * The most specific place name known (area, thana, district).
     *
     * @return array{name_bn: string, name_en: string}|null
     */
    private function location(Place $place): ?array
    {
        $named = $place->area ?? $place->upazila ?? $place->district;

        if (! $named instanceof Area && ! $named instanceof Upazila && ! $named instanceof District) {
            return null;
        }

        return ['name_bn' => $named->name_bn, 'name_en' => $named->name_en];
    }
}
