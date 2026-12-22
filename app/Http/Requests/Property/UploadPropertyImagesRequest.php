<?php

namespace App\Http\Requests\Property;

use App\Models\Property;
use App\Services\PropertyImageService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UploadPropertyImagesRequest extends FormRequest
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
        $images = config('varatiya.uploads.images');

        return [
            'images' => ['required', 'array', 'min:1', 'max:'.$images['max_count']],
            'images.*' => [
                'required',
                'file',
                'image',
                'mimes:'.implode(',', $images['mimes']),
                'max:'.$images['max_kb'],
                'dimensions:min_width='.PropertyImageService::MIN_WIDTH.',min_height='.PropertyImageService::MIN_HEIGHT,
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Property $property */
                $property = $this->route('property');
                $max = (int) config('varatiya.uploads.images.max_count');
                $incoming = count((array) $this->file('images'));

                if ($property->images()->count() + $incoming > $max) {
                    $validator->errors()->add('images', __('properties.images.too_many', ['max' => $max]));
                }
            },
        ];
    }
}
