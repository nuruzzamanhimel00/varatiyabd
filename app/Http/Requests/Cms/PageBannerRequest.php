<?php

namespace App\Http\Requests\Cms;

use App\Enums\PageBannerKey;
use App\Http\Requests\Cms\Concerns\ValidatesBilingualContent;
use App\Services\Cms\PageBanners;
use App\Support\BilingualText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Save the banner of one public page. Text is plain text in Bangla and English. A picture is
 * either a new file or "keep the one there is", so a request can never name a stored file.
 */
class PageBannerRequest extends FormRequest
{
    use ValidatesBilingualContent;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'visible' => ['required', 'boolean'],
            'art' => ['required', Rule::in(PageBanners::ART)],
            'keep_image' => ['nullable', 'boolean'],
            'file' => $this->fileRules(800, 600),
            ...($this->banner()->hasText() ? [
                ...$this->textRules('title', 120, true),
                ...$this->textRules('subtitle', 320),
            ] : []),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['file.dimensions' => __('home.validation.image_size', ['size' => '800×600'])];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = ['file' => __('home.attributes.image'), 'art' => __('banners.attributes.art'), 'visible' => __('banners.attributes.visible')];

        foreach (['title', 'subtitle'] as $field) {
            foreach (BilingualText::LOCALES as $locale) {
                $names["{$field}.{$locale}"] = __("home.attributes.{$field}").' ('.__("cms.attributes.lang_{$locale}").')';
            }
        }

        return $names;
    }

    /**
     * The validated values in the stored shape, without the picture.
     *
     * @return array<string, mixed>
     */
    public function values(): array
    {
        $text = $this->banner()->hasText();

        return [
            'is_visible' => $this->boolean('visible'),
            'art' => $this->validated('art'),
            'title' => $text ? $this->text('title') : null,
            'subtitle' => $text ? $this->text('subtitle') : null,
        ];
    }

    private function banner(): PageBannerKey
    {
        $key = $this->route('banner');

        return $key instanceof PageBannerKey ? $key : PageBannerKey::from((string) $key);
    }
}
