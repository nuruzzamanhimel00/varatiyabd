<?php

namespace App\Http\Requests\Property;

use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReorderPropertyImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageImages', $this->route('property')) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * The order must name exactly the listing's own photos.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Property $property */
                $property = $this->route('property');
                $owned = $property->images()->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
                $given = collect((array) $this->input('order'))->map(fn ($id): int => (int) $id)->sort()->values()->all();

                if ($owned !== $given) {
                    $validator->errors()->add('order', __('properties.images.reorder_mismatch'));
                }
            },
        ];
    }

    /**
     * @return list<int>
     */
    public function orderedIds(): array
    {
        return array_values(array_map('intval', (array) $this->validated('order')));
    }
}
