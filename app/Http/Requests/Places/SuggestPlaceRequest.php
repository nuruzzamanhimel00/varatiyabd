<?php

namespace App\Http\Requests\Places;

use App\Models\Place;
use App\Models\User;
use App\Services\Places\PlaceDuplicates;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A signed-in user suggests a missing place. Besides the field rules it refuses
 * a place that is already listed (or waiting) nearby, and caps how many
 * suggestions one user can have in review at once.
 */
class SuggestPlaceRequest extends FormRequest
{
    use ValidatesPlaceFields;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->isApproved();
    }

    protected function prepareForValidation(): void
    {
        $this->normalisePlaceInput();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->placeFieldRules(),
            'note' => ['nullable', 'string', 'max:'.(int) config('places.suggest.note_max', 500)],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->pendingCount() >= (int) config('places.suggest.max_pending', 10)) {
                    $validator->errors()->add('name_en', __('places.errors.too_many_pending'));

                    return;
                }

                $duplicates = app(PlaceDuplicates::class)->find(
                    $this->input('name_bn'),
                    $this->input('name_en'),
                    (float) $this->input('latitude'),
                    (float) $this->input('longitude'),
                );

                if ($duplicates !== []) {
                    $validator->errors()->add($this->filled('name_en') ? 'name_en' : 'name_bn', __('places.errors.already_listed'));
                }
            },
        ];
    }

    private function pendingCount(): int
    {
        return Place::query()
            ->where('submitted_by', $this->user()?->getKey())
            ->where('status', 'pending')
            ->count();
    }
}
