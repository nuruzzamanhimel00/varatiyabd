<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\Upazila;
use App\Services\ReferenceData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the administrative location tree.
 *
 * The 8 divisions and 64 districts are complete. Cities, thanas/upazilas and
 * popular areas (with approximate coordinates) exist only for the Dhaka,
 * Chattogram and Khulna districts and are PLACEHOLDER data: verify them
 * against official sources before launch (launch blocker).
 *
 * Idempotent: rows are matched on their natural key (slug within the parent)
 * and names/order are refreshed; `is_active` and rows added by admins are never
 * touched, nothing is deleted.
 */
class LocationSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array{slug: string, name_bn: string, name_en: string, districts: list<array{0: string, 1: string, 2: string}>}> $divisions */
        $divisions = require __DIR__.'/data/divisions.php';

        /** @var array<string, array{cities: list<array<int, mixed>>, upazilas: list<array<int, mixed>>}> $details */
        $details = require __DIR__.'/data/location-details.php';

        DB::transaction(function () use ($divisions, $details): void {
            foreach ($divisions as $divisionIndex => $divisionRow) {
                $division = Division::query()->updateOrCreate(
                    ['slug' => $divisionRow['slug']],
                    [
                        'name_bn' => $divisionRow['name_bn'],
                        'name_en' => $divisionRow['name_en'],
                        'sort_order' => $divisionIndex + 1,
                    ],
                );

                foreach ($divisionRow['districts'] as $districtIndex => [$slug, $nameBn, $nameEn]) {
                    $district = District::query()->updateOrCreate(
                        ['division_id' => $division->id, 'slug' => $slug],
                        ['name_bn' => $nameBn, 'name_en' => $nameEn, 'sort_order' => $districtIndex + 1],
                    );

                    if (isset($details[$slug])) {
                        $this->seedDistrictDetails($district, $details[$slug]);
                    }
                }
            }
        });

        app(ReferenceData::class)->forget();
    }

    /**
     * @param  array{cities: list<array<int, mixed>>, upazilas: list<array<int, mixed>>}  $detail
     */
    private function seedDistrictDetails(District $district, array $detail): void
    {
        $cities = [];

        foreach ($detail['cities'] as $index => [$slug, $nameBn, $nameEn, $latitude, $longitude]) {
            $cities[$slug] = City::query()->updateOrCreate(
                ['district_id' => $district->id, 'slug' => $slug],
                [
                    'name_bn' => $nameBn,
                    'name_en' => $nameEn,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'sort_order' => $index + 1,
                ],
            );
        }

        foreach ($detail['upazilas'] as $index => [$slug, $nameBn, $nameEn, $citySlug, $areas]) {
            $city = $citySlug === null ? null : ($cities[$citySlug] ?? null);

            $upazila = Upazila::query()->updateOrCreate(
                ['district_id' => $district->id, 'slug' => $slug],
                [
                    'city_id' => $city?->id,
                    'name_bn' => $nameBn,
                    'name_en' => $nameEn,
                    'sort_order' => $index + 1,
                ],
            );

            foreach ($areas as $areaIndex => [$areaSlug, $areaNameBn, $areaNameEn, $latitude, $longitude]) {
                Area::query()->updateOrCreate(
                    ['upazila_id' => $upazila->id, 'slug' => $areaSlug],
                    [
                        'city_id' => $city?->id,
                        'name_bn' => $areaNameBn,
                        'name_en' => $areaNameEn,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'sort_order' => $areaIndex + 1,
                    ],
                );
            }
        }
    }
}
