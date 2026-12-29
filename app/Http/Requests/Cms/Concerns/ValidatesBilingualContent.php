<?php

namespace App\Http\Requests\Cms\Concerns;

use App\Support\BilingualText;

/**
 * Rules and reading of `{bn, en}` texts and pictures, shared by the CMS forms.
 */
trait ValidatesBilingualContent
{
    /**
     * @return array<string, list<string>>
     */
    private function textRules(string $field, int $max, bool $required = false): array
    {
        return [
            $field => [$required ? 'required' : 'nullable', 'array:'.implode(',', BilingualText::LOCALES)],
            "{$field}.bn" => [$required ? 'required' : 'nullable', 'string', "max:{$max}"],
            "{$field}.en" => ['nullable', 'string', "max:{$max}"],
        ];
    }

    /**
     * @return list<string>
     */
    private function fileRules(int $width, int $height): array
    {
        /** @var array{mimes: list<string>, max_kb: int} $images */
        $images = config('varatiya.uploads.images');

        return [
            'nullable', 'file', 'image', 'mimes:'.implode(',', $images['mimes']), 'max:'.$images['max_kb'],
            "dimensions:min_width={$width},min_height={$height},max_width=8000,max_height=8000",
        ];
    }

    /**
     * @return array{bn: string, en: string}
     */
    private function text(string $field): array
    {
        return [
            'bn' => trim((string) $this->validated("{$field}.bn")),
            'en' => trim((string) $this->validated("{$field}.en")),
        ];
    }
}
