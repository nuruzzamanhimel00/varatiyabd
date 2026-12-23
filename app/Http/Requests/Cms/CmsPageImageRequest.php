<?php

namespace App\Http\Requests\Cms;

use App\Services\Cms\CmsPageImages;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The optional social-sharing image of a page. Validated here, then decoded and
 * re-encoded by {@see CmsPageImages} (never stored as uploaded).
 */
class CmsPageImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        /** @var array{mimes: list<string>, max_kb: int} $images */
        $images = config('varatiya.uploads.images');

        return [
            'og_image' => [
                'required',
                'file',
                'image',
                'mimes:'.implode(',', $images['mimes']),
                'max:'.$images['max_kb'],
                'dimensions:min_width=600,min_height=315',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['og_image' => __('cms.attributes.og_image')];
    }
}
