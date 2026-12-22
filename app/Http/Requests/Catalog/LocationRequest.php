<?php

namespace App\Http\Requests\Catalog;

use App\Models\City;
use App\Models\Upazila;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Create (`POST /admin/locations`, level in the body) and update
 * (`PUT /admin/locations/{level}/{id}`, level in the route) for any level.
 */
class LocationRequest extends AdminCatalogRequest
{
    /**
     * Bounding box around Bangladesh with a little margin.
     */
    private const LATITUDE_RANGE = '20.5,26.8';

    private const LONGITUDE_RANGE = '87.9,92.8';

    public function isUpdate(): bool
    {
        return $this->route('level') !== null;
    }

    /**
     * Level being edited: from the route on update, from the body on create.
     */
    public function level(): LocationLevel
    {
        $level = LocationLevel::tryFrom((string) ($this->route('level') ?? $this->input('level')));

        return $level ?? abort(422, __('catalog.validation.invalid_level'));
    }

    /**
     * The row being updated (404 when it does not exist).
     */
    public function existing(): Model
    {
        $model = $this->level()->modelClass()::query()->find((int) $this->route('id'));

        return $model ?? abort(404);
    }

    /**
     * Parent id for slug scoping: the body on create, the row itself on update.
     */
    public function parentId(): ?int
    {
        $column = $this->level()->parentColumn();

        if ($column === null) {
            return null;
        }

        $id = $this->isUpdate() ? $this->existing()->getAttribute($column) : $this->input('parent_id');

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if (! $this->isUpdate() && LocationLevel::tryFrom((string) $this->input('level')) === null) {
            return ['level' => ['required', Rule::enum(LocationLevel::class)]];
        }

        $level = $this->level();
        $parentLevel = $level->parentLevel();
        $table = $level->modelClass()::query()->getModel()->getTable();
        $existingId = $this->isUpdate() ? (int) $this->existing()->getKey() : null;
        $parentId = $this->parentId();

        $rules = [
            ...$this->nameRules(),
            'slug' => [
                'nullable', 'string', 'max:150', $this->slugFormat(),
                Rule::unique($table, 'slug')
                    ->when($level->parentColumn() !== null, fn ($rule) => $rule->where($level->parentColumn(), $parentId))
                    ->ignore($existingId),
            ],
        ];

        if (! $this->isUpdate()) {
            $rules['level'] = ['required', Rule::enum(LocationLevel::class)];
            $rules['is_active'] = ['sometimes', 'boolean'];

            if ($parentLevel !== null) {
                $parentTable = $parentLevel->modelClass()::query()->getModel()->getTable();
                $rules['parent_id'] = ['required', 'integer', Rule::exists($parentTable, 'id')];
            }
        }

        if ($level->hasCoordinates()) {
            $rules['latitude'] = ['nullable', 'numeric', 'between:'.self::LATITUDE_RANGE, 'required_with:longitude'];
            $rules['longitude'] = ['nullable', 'numeric', 'between:'.self::LONGITUDE_RANGE, 'required_with:latitude'];
        }

        if ($level->hasCityLink()) {
            $rules['city_id'] = ['nullable', 'integer', $this->cityInSameDistrict($level, $parentId)];
        }

        return $rules;
    }

    /**
     * A linked city must belong to the same district as the row.
     */
    private function cityInSameDistrict(LocationLevel $level, ?int $parentId): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($level, $parentId): void {
            if ($value === null || $parentId === null) {
                return;
            }

            $districtId = $level === LocationLevel::Area
                ? Upazila::query()->whereKey($parentId)->value('district_id')
                : $parentId;

            $matches = City::query()->whereKey($value)->where('district_id', $districtId)->exists();

            if (! $matches) {
                $fail(__('catalog.validation.city_other_district'));
            }
        };
    }
}
