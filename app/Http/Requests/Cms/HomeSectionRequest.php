<?php

namespace App\Http\Requests\Cms;

use App\Enums\HomeSectionKey;
use App\Http\Requests\Cms\Concerns\ValidatesBilingualContent;
use App\Services\Cms\HomeImages;
use App\Services\Cms\HomePage;
use App\Support\BilingualText;
use App\Support\YouTube;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Save one home page section (multipart: new pictures travel with the text). Every text is
 * plain text in Bangla and English; no field takes HTML. The one link is the YouTube address of
 * the story, of which only the video id is kept.
 *
 * A picture is either the name the section already uses or a new file, so a request can
 * never point the page at some other stored file.
 */
class HomeSectionRequest extends FormRequest
{
    use ValidatesBilingualContent;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function section(): HomeSectionKey
    {
        $key = $this->route('section');

        return $key instanceof HomeSectionKey ? $key : HomeSectionKey::from((string) $key);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $key = $this->section();
        $rules = [
            ...$this->textRules('title', 160, true),
            ...$this->textRules('subtitle', 320),
        ];

        if ($key->hasButton()) {
            $rules += $this->textRules('button', 60, true);
        }

        if ($key->hasSign()) {
            $rules += $this->textRules('sign', 24, true);
        }

        $range = $key->itemRange();

        if ($range !== null) {
            $rules['items'] = ['required', 'array', 'list', "min:{$range[0]}", "max:{$range[1]}"];
            $rules += $this->textRules('items.*.title', 160, true);
            $rules += $this->textRules('items.*.body', $key === HomeSectionKey::Faq ? 1000 : 320, true);

            if (HomePage::icons($key) !== []) {
                $rules['items.*.icon'] = ['required', Rule::in(HomePage::icons($key))];
            }

            if ($key === HomeSectionKey::Visit) {
                $rules['items.*.icon'][] = 'distinct';
            }

            if ($key === HomeSectionKey::How) {
                $rules['items.*.group'] = ['required', Rule::in(HomePage::GROUPS)];
            }
        }

        $limit = $key->limitRange();

        if ($limit !== null) {
            $rules['limit'] = ['required', 'integer', "between:{$limit[0]},{$limit[1]}"];
        }

        if ($key->defaultPlaces() !== null) {
            $rules['places'] = ['nullable', 'array', 'list'];
            $rules['places.*'] = ['distinct', Rule::in(HomePage::PLACES)];
        }

        return $rules + match ($key) {
            HomeSectionKey::Hero => [
                'style' => ['required', Rule::in(HomePage::STYLES)],
                'interval' => ['required', 'integer', 'between:'.implode(',', HomePage::INTERVAL)],
                'slides' => ['required', 'array', 'list', 'min:1', 'max:'.HomePage::MAX_SLIDES],
                'slides.*.image' => ['nullable', 'string', 'max:80'],
                'slides.*.file' => $this->fileRules(1200, 675),
                ...$this->textRules('slides.*.alt', 190),
            ],
            HomeSectionKey::Stats => [
                'minimum' => ['required', 'integer', 'between:'.implode(',', HomePage::MINIMUM)],
                'counters' => ['required', 'array', 'list', 'size:'.count(HomePage::COUNTERS)],
                'counters.*.source' => ['required', 'distinct', Rule::in(HomePage::COUNTERS)],
                'counters.*.visible' => ['required', 'boolean'],
                ...$this->textRules('counters.*.label', 40, true),
            ],
            HomeSectionKey::Budget => [
                'ceiling' => ['required', 'integer', 'min:'.HomePage::MIN_CEILING, Rule::in(HomePage::BUDGETS)],
                'start' => ['required', 'integer', Rule::in(HomePage::BUDGETS), 'lte:ceiling'],
            ],
            HomeSectionKey::Categories => [
                'images' => ['nullable', 'array', 'max:50'],
                'images.*.slug' => ['required', 'string', 'distinct', Rule::exists('property_categories', 'slug')],
                'images.*.image' => ['nullable', 'string', 'max:80'],
                'images.*.file' => $this->fileRules(800, 600),
            ],
            HomeSectionKey::Featured => [
                'mode' => ['required', Rule::in(HomePage::MODES)],
                'property_ids' => ['nullable', 'array', 'max:12'],
                'property_ids.*' => ['integer', 'distinct', Rule::exists('properties', 'id')],
            ],
            HomeSectionKey::Story => [
                'video' => ['nullable', 'string', 'max:300'],
                'image' => ['nullable', 'string', 'max:80'],
                'file' => $this->fileRules(1200, 675),
            ],
            HomeSectionKey::Owner => [
                'image' => ['nullable', 'string', 'max:80'],
                'file' => $this->fileRules(800, 600),
            ],
            default => [],
        };
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->section() === HomeSectionKey::How) {
                    $groups = array_unique(array_column((array) $this->input('items'), 'group'));

                    if (count($groups) < count(HomePage::GROUPS)) {
                        $validator->errors()->add('items', __('home.validation.both_groups'));
                    }
                }

                if ($this->section() === HomeSectionKey::Stats && $this->collect('counters')->filter(fn (mixed $counter): bool => is_array($counter) && (bool) ($counter['visible'] ?? false))->count() < HomePage::MIN_COUNTERS) {
                    $validator->errors()->add('counters', __('home.validation.counters', ['min' => HomePage::MIN_COUNTERS]));
                }

                if ($this->section() === HomeSectionKey::Story && $this->filled('video') && YouTube::id($this->string('video')->toString()) === null) {
                    $validator->errors()->add('video', __('home.validation.video'));
                }

                $this->checkPictures($validator);
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slides.*.file.dimensions' => __('home.validation.image_size', ['size' => '1200×675']),
            'images.*.file.dimensions' => __('home.validation.image_size', ['size' => '800×600']),
            'start.lte' => __('home.validation.start'),
            'items.*.icon.distinct' => __('home.validation.spot'),
            'file.dimensions' => __('home.validation.image_size', ['size' => $this->section() === HomeSectionKey::Story ? '1200×675' : '800×600']),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [];

        foreach ([
            'title' => 'title', 'subtitle' => 'subtitle', 'button' => 'button', 'sign' => 'sign', 'counters.*.label' => 'counter_label',
            'items.*.title' => 'item_title', 'items.*.body' => 'item_body', 'slides.*.alt' => 'alt',
        ] as $field => $label) {
            foreach (BilingualText::LOCALES as $locale) {
                $names["{$field}.{$locale}"] = __("home.attributes.{$label}").' ('.__("cms.attributes.lang_{$locale}").')';
            }
        }

        foreach (['items' => 'items', 'slides' => 'slides', 'interval' => 'interval', 'style' => 'style', 'minimum' => 'minimum', 'counters' => 'counters', 'limit' => 'limit', 'property_ids' => 'properties', 'property_ids.*' => 'properties', 'places' => 'places', 'places.*' => 'places', 'start' => 'start', 'ceiling' => 'ceiling', 'items.*.icon' => 'icon', 'video' => 'video'] as $field => $label) {
            $names[$field] = __("home.attributes.{$label}");
        }

        foreach (['slides.*.file', 'images.*.file', 'file'] as $field) {
            $names[$field] = __('home.attributes.image');
        }

        return $names;
    }

    /**
     * The validated text in the stored shape.
     *
     * @return array<string, mixed>
     */
    public function content(): array
    {
        $key = $this->section();
        $content = ['title' => $this->text('title'), 'subtitle' => $this->text('subtitle')];

        if ($key->hasButton()) {
            $content['button'] = $this->text('button');
        }

        if ($key->hasSign()) {
            $content['sign'] = $this->text('sign');
        }

        if ($key->itemRange() !== null) {
            $content['items'] = [];

            foreach ($this->positions('items') as $index) {
                $content['items'][] = [
                    'title' => $this->text("items.{$index}.title"),
                    'body' => $this->text("items.{$index}.body"),
                    'icon' => $this->validated("items.{$index}.icon"),
                    'group' => $this->validated("items.{$index}.group"),
                ];
            }
        }

        return $content;
    }

    /**
     * The validated settings in the stored shape; `$store` keeps a new picture and returns its name.
     *
     * @param  callable(UploadedFile, int, string): string  $store
     * @return array<string, mixed>|null
     */
    public function settings(callable $store): ?array
    {
        $places = $this->section()->defaultPlaces() === null ? [] : [
            'places' => array_values((array) $this->validated('places')),
        ];

        $settings = match ($this->section()) {
            HomeSectionKey::Hero => [
                'style' => $this->validated('style'),
                'interval' => (int) $this->validated('interval'),
                'slides' => array_map(fn (int $index): array => [
                    'image' => $this->picture("slides.{$index}.", HomeImages::WIDE, $store),
                    'alt' => $this->text("slides.{$index}.alt"),
                ], $this->positions('slides')),
            ],
            HomeSectionKey::Stats => [
                'minimum' => (int) $this->validated('minimum'),
                'counters' => array_map(fn (int $index): array => [
                    'source' => $this->validated("counters.{$index}.source"),
                    'label' => $this->text("counters.{$index}.label"),
                    'visible' => $this->boolean("counters.{$index}.visible"),
                ], $this->positions('counters')),
            ],
            HomeSectionKey::Budget => [
                'start' => (int) $this->validated('start'),
                'ceiling' => (int) $this->validated('ceiling'),
            ],
            HomeSectionKey::Categories => ['images' => $this->categoryPictures($store)],
            HomeSectionKey::Featured => [
                'mode' => $this->validated('mode'),
                'limit' => (int) $this->validated('limit'),
                'property_ids' => array_values(array_map(intval(...), (array) $this->validated('property_ids'))),
            ],
            HomeSectionKey::Latest, HomeSectionKey::Areas => ['limit' => (int) $this->validated('limit')],
            HomeSectionKey::Story => [
                'video' => YouTube::id($this->string('video')->toString()),
                'image' => $this->picture('', HomeImages::WIDE, $store),
            ],
            HomeSectionKey::Owner => ['image' => $this->picture('', HomeImages::CARD, $store)],
            default => [],
        } + $places;

        return $settings === [] ? null : $settings;
    }

    /**
     * Positions of a validated list in the order it was sent. `validated()` alone puts entries
     * with a new file after those that keep their picture.
     *
     * @return list<int>
     */
    private function positions(string $list): array
    {
        $positions = array_map(intval(...), array_keys((array) $this->validated($list)));
        sort($positions);

        return $positions;
    }

    /**
     * @param  callable(UploadedFile, int, string): string  $store
     * @return array<string, string>
     */
    private function categoryPictures(callable $store): array
    {
        $pictures = [];

        foreach ($this->positions('images') as $index) {
            $name = $this->picture("images.{$index}.", HomeImages::CARD, $store);

            if ($name !== null) {
                $pictures[(string) $this->validated("images.{$index}.slug")] = $name;
            }
        }

        return $pictures;
    }

    /**
     * @param  callable(UploadedFile, int, string): string  $store
     */
    private function picture(string $prefix, int $height, callable $store): ?string
    {
        $file = $this->file("{$prefix}file");

        if ($file instanceof UploadedFile) {
            return $store($file, $height, "{$prefix}file");
        }

        $name = $this->validated("{$prefix}image");

        return is_string($name) ? $name : null;
    }

    private function checkPictures(Validator $validator): void
    {
        $known = HomePage::imageNames(app(HomePage::class)->find($this->section())['settings']);

        $prefixes = match ($this->section()) {
            HomeSectionKey::Hero => array_map(static fn (int|string $i): string => "slides.{$i}.", array_keys((array) $this->input('slides'))),
            HomeSectionKey::Categories => array_map(static fn (int|string $i): string => "images.{$i}.", array_keys((array) $this->input('images'))),
            HomeSectionKey::Owner, HomeSectionKey::Story => [''],
            default => [],
        };

        foreach ($prefixes as $prefix) {
            if ($this->file("{$prefix}file") !== null) {
                continue;
            }

            $name = $this->input("{$prefix}image");

            if ($name === null && $this->section() !== HomeSectionKey::Categories) {
                $validator->errors()->add("{$prefix}file", __('home.validation.image_missing'));
            } elseif ($name !== null && ! in_array($name, $known, true)) {
                $validator->errors()->add("{$prefix}file", __('home.validation.image_unknown'));
            }
        }
    }
}
