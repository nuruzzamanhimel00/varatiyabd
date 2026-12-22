<?php

namespace App\Http\Requests\Catalog;

use App\Models\Area;
use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\Upazila;
use Illuminate\Database\Eloquent\Model;

/**
 * The five editable levels of the location tree and how they relate.
 *
 * Division > District > City | Upazila (thana) > Area. A city belongs to a
 * district; upazilas and areas may additionally point at a city.
 */
enum LocationLevel: string
{
    case Division = 'division';
    case District = 'district';
    case City = 'city';
    case Upazila = 'upazila';
    case Area = 'area';

    /**
     * @return class-string<Model>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Division => Division::class,
            self::District => District::class,
            self::City => City::class,
            self::Upazila => Upazila::class,
            self::Area => Area::class,
        };
    }

    /**
     * Level whose rows this level hangs under (null for divisions).
     */
    public function parentLevel(): ?self
    {
        return match ($this) {
            self::Division => null,
            self::District => self::Division,
            self::City, self::Upazila => self::District,
            self::Area => self::Upazila,
        };
    }

    /**
     * Foreign key column pointing at the parent row.
     */
    public function parentColumn(): ?string
    {
        return match ($this) {
            self::Division => null,
            self::District => 'division_id',
            self::City, self::Upazila => 'district_id',
            self::Area => 'upazila_id',
        };
    }

    /**
     * Levels shown beneath a row of this level when drilling down.
     *
     * @return list<self>
     */
    public function childLevels(): array
    {
        return match ($this) {
            self::Division => [self::District],
            self::District => [self::City, self::Upazila],
            self::Upazila => [self::Area],
            self::City, self::Area => [],
        };
    }

    /**
     * Whether rows carry latitude and longitude columns.
     */
    public function hasCoordinates(): bool
    {
        return $this === self::City || $this === self::Area;
    }

    /**
     * Whether rows may reference a city (`city_id`).
     */
    public function hasCityLink(): bool
    {
        return $this === self::Upazila || $this === self::Area;
    }

    /**
     * Relations counted to decide whether the row can still be deleted.
     *
     * @return list<string>
     */
    public function blockingRelations(): array
    {
        return match ($this) {
            self::Division => ['districts', 'properties'],
            self::District => ['cities', 'upazilas', 'properties'],
            self::City => ['upazilas', 'areas', 'properties'],
            self::Upazila => ['areas', 'properties'],
            self::Area => ['properties'],
        };
    }

    /**
     * Relations counted as drill-down children.
     *
     * @return list<string>
     */
    public function childRelations(): array
    {
        return match ($this) {
            self::Division => ['districts'],
            self::District => ['cities', 'upazilas'],
            self::Upazila => ['areas'],
            self::City, self::Area => [],
        };
    }
}
