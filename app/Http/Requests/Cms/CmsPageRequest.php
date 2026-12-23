<?php

namespace App\Http\Requests\Cms;

use App\Enums\CmsPageKind;
use App\Enums\CmsPageStatus;
use App\Models\CmsPage;
use App\Services\Cms\CmsPages;
use App\Support\DhakaTime;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Throwable;

/**
 * Create or edit an information page. Content is validated as structured plain
 * text (sections and FAQs); there is no field that accepts HTML.
 */
class CmsPageRequest extends FormRequest
{
    public const PUBLICATIONS = ['draft', 'published', 'scheduled'];

    /** The `datetime-local` format the form sends; read as Bangladesh time. */
    public const LOCAL_FORMAT = 'Y-m-d\TH:i';

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'title_bn' => ['required', 'string', 'max:190'],
            'title_en' => ['nullable', 'string', 'max:190'],
            'lead_bn' => ['nullable', 'string', 'max:2000'],
            'lead_en' => ['nullable', 'string', 'max:2000'],
            'seo_title_bn' => ['nullable', 'string', 'max:190'],
            'seo_title_en' => ['nullable', 'string', 'max:190'],
            'seo_description_bn' => ['nullable', 'string', 'max:320'],
            'seo_description_en' => ['nullable', 'string', 'max:320'],
            'show_in_footer' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_legal_draft' => ['sometimes', 'boolean'],
            'publication' => ['required', Rule::in(self::PUBLICATIONS)],
            'published_at' => ['nullable', 'required_if:publication,scheduled', 'date_format:'.self::LOCAL_FORMAT],
            ...$this->contentRules('bn'),
            ...$this->contentRules('en'),
        ];

        if ($this->existingPage() === null) {
            $rules['kind'] = ['required', Rule::enum(CmsPageKind::class)];
            $rules['slug'] = [
                'required',
                'string',
                'max:80',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('cms_pages', 'slug'),
            ];
        }

        return $rules;
    }

    /**
     * Cross-field rules that need the parsed input.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->checkSlugForKind($validator);
                $this->checkSchedule($validator);
                $this->checkPublishable($validator);
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => __('cms.validation.slug_format'),
            'slug.unique' => __('cms.validation.slug_taken'),
            'published_at.required_if' => __('cms.validation.schedule_required'),
            'published_at.date_format' => __('cms.validation.schedule_format'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [];

        foreach (['title', 'lead', 'seo_title', 'seo_description', 'content'] as $field) {
            foreach (['bn', 'en'] as $locale) {
                $names["{$field}_{$locale}"] = __("cms.attributes.{$field}_{$locale}");
            }
        }

        foreach (['bn', 'en'] as $locale) {
            $language = __("cms.attributes.lang_{$locale}");

            foreach (['heading' => 'section_heading', 'paragraphs' => 'section_paragraphs', 'items' => 'section_items', 'steps' => 'section_steps'] as $field => $label) {
                $names["content_{$locale}.sections.*.{$field}"] = __("cms.attributes.{$label}")." ({$language})";
                $names["content_{$locale}.sections.*.{$field}.*"] = __("cms.attributes.{$label}")." ({$language})";
            }

            foreach (['question' => 'faq_question', 'answer' => 'faq_answer'] as $field => $label) {
                $names["content_{$locale}.faqs.*.{$field}"] = __("cms.attributes.{$label}")." ({$language})";
            }
        }

        foreach (['slug', 'kind', 'publication', 'published_at', 'sort_order', 'show_in_footer', 'is_legal_draft'] as $field) {
            $names[$field] = __("cms.attributes.{$field}");
        }

        return $names;
    }

    /**
     * Model attributes for the validated input (the slug and kind only on create).
     *
     * @return array<string, mixed>
     */
    public function pageAttributes(?CmsPage $existing): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        $attributes = [
            'title_bn' => $this->text($data['title_bn'] ?? null),
            'title_en' => $this->text($data['title_en'] ?? null),
            'lead_bn' => $this->text($data['lead_bn'] ?? null),
            'lead_en' => $this->text($data['lead_en'] ?? null),
            'content_bn' => CmsPages::normaliseContent($data['content_bn'] ?? null),
            'content_en' => CmsPages::normaliseContent($data['content_en'] ?? null),
            'seo_title_bn' => $this->text($data['seo_title_bn'] ?? null),
            'seo_title_en' => $this->text($data['seo_title_en'] ?? null),
            'seo_description_bn' => $this->text($data['seo_description_bn'] ?? null),
            'seo_description_en' => $this->text($data['seo_description_en'] ?? null),
            'show_in_footer' => (bool) ($data['show_in_footer'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_legal_draft' => (bool) ($data['is_legal_draft'] ?? false),
            ...$this->publicationAttributes($existing),
        ];

        if ($existing === null) {
            $attributes['slug'] = (string) $data['slug'];
            $attributes['kind'] = CmsPageKind::from((string) $data['kind']);
        }

        return $attributes;
    }

    /**
     * `draft`, `published` (now, or keep an earlier publish time) or `scheduled` (a future Dhaka time).
     *
     * @return array{status: CmsPageStatus, published_at: CarbonImmutable|null}
     */
    public function publicationAttributes(?CmsPage $existing): array
    {
        return match ($this->input('publication')) {
            'scheduled' => [
                'status' => CmsPageStatus::Published,
                'published_at' => $this->scheduledAt(),
            ],
            'published' => [
                'status' => CmsPageStatus::Published,
                'published_at' => $existing?->published_at !== null && $existing->published_at->isPast()
                    ? $existing->published_at
                    : CarbonImmutable::now(),
            ],
            default => ['status' => CmsPageStatus::Draft, 'published_at' => null],
        };
    }

    private function existingPage(): ?CmsPage
    {
        $page = $this->route('cmsPage');

        return $page instanceof CmsPage ? $page : null;
    }

    private function kind(): CmsPageKind
    {
        $existing = $this->existingPage();

        if ($existing !== null) {
            return $existing->kind;
        }

        return CmsPageKind::tryFrom((string) $this->input('kind')) ?? CmsPageKind::Custom;
    }

    private function scheduledAt(): ?CarbonImmutable
    {
        try {
            return CarbonImmutable::createFromFormat(self::LOCAL_FORMAT, (string) $this->input('published_at'), DhakaTime::TIMEZONE)
                ->setTimezone('UTC');
        } catch (Throwable) {
            return null;
        }
    }

    private function checkSlugForKind(Validator $validator): void
    {
        if ($this->existingPage() !== null) {
            return;
        }

        $slug = (string) $this->input('slug');

        if ($this->kind() === CmsPageKind::Builtin) {
            if (! CmsPages::isOverridable($slug)) {
                $validator->errors()->add('slug', __('cms.validation.slug_not_builtin'));
            }

            return;
        }

        if (in_array($slug, CmsPages::reservedSlugs(), true)) {
            $validator->errors()->add('slug', __('cms.validation.slug_reserved'));
        }
    }

    private function checkSchedule(Validator $validator): void
    {
        if ($this->input('publication') !== 'scheduled') {
            return;
        }

        $at = $this->scheduledAt();

        if ($at === null || ! $at->isFuture()) {
            $validator->errors()->add('published_at', __('cms.validation.schedule_future'));
        }
    }

    /**
     * A new custom page needs some Bangla text before it can go live.
     */
    private function checkPublishable(Validator $validator): void
    {
        if ($this->input('publication') === 'draft' || $this->kind() !== CmsPageKind::Custom) {
            return;
        }

        $content = CmsPages::normaliseContent($this->input('content_bn'));

        if (CmsPages::isEmptyContent($content) && trim((string) $this->input('lead_bn')) === '') {
            $validator->errors()->add('content_bn', __('cms.validation.content_required'));
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function contentRules(string $locale): array
    {
        $key = "content_{$locale}";

        return [
            $key => ['nullable', 'array'],
            "{$key}.sections" => ['nullable', 'array', 'max:60'],
            "{$key}.sections.*" => ['array'],
            "{$key}.sections.*.heading" => ['nullable', 'string', 'max:190'],
            "{$key}.sections.*.paragraphs" => ['nullable', 'array', 'max:100'],
            "{$key}.sections.*.paragraphs.*" => ['nullable', 'string', 'max:10000'],
            "{$key}.sections.*.items" => ['nullable', 'array', 'max:100'],
            "{$key}.sections.*.items.*" => ['nullable', 'string', 'max:2000'],
            "{$key}.sections.*.steps" => ['nullable', 'array', 'max:100'],
            "{$key}.sections.*.steps.*" => ['nullable', 'string', 'max:2000'],
            "{$key}.faqs" => ['nullable', 'array', 'max:60'],
            "{$key}.faqs.*" => ['array'],
            "{$key}.faqs.*.question" => ['nullable', 'string', 'max:300'],
            "{$key}.faqs.*.answer" => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
