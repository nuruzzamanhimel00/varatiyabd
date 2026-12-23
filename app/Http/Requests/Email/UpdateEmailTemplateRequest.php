<?php

namespace App\Http\Requests\Email;

use App\Models\EmailTemplate;
use App\Support\Email\EmailTemplateCatalog;
use App\Support\Email\EmailTemplateRenderer;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Plain-text subject and body per language. No HTML, and only the placeholders
 * the notification type offers.
 */
class UpdateEmailTemplateRequest extends FormRequest
{
    public const SUBJECT_MAX = 150;

    public const BODY_MAX = 3000;

    public function authorize(): bool
    {
        return $this->user()?->can('update', EmailTemplate::class) === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [];

        foreach (['bn', 'en'] as $locale) {
            $rules["subject_{$locale}"] = ['nullable', 'string', 'max:'.self::SUBJECT_MAX, 'not_regex:/[\r\n]/', 'not_regex:/<[^>]*>/', $this->placeholderRule()];
            $rules["body_{$locale}"] = ['nullable', 'string', 'max:'.self::BODY_MAX, 'not_regex:/<[^>]*>/', $this->placeholderRule()];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'not_regex' => __('email.validation.no_html'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'subject_bn' => __('email.attributes.subject_bn'),
            'subject_en' => __('email.attributes.subject_en'),
            'body_bn' => __('email.attributes.body_bn'),
            'body_en' => __('email.attributes.body_en'),
        ];
    }

    /**
     * Normalised values, blank fields as null.
     *
     * @return array<string, string|null>
     */
    public function templateFields(): array
    {
        $fields = [];

        foreach (['subject_bn', 'subject_en', 'body_bn', 'body_en'] as $field) {
            $value = trim((string) $this->input($field, ''));
            $fields[$field] = $value === '' ? null : $value;
        }

        return $fields;
    }

    private function placeholderRule(): Closure
    {
        $type = (string) $this->route('type');

        return function (string $attribute, mixed $value, Closure $fail) use ($type): void {
            if (! is_string($value) || ! EmailTemplateCatalog::has($type)) {
                return;
            }

            $allowed = EmailTemplateCatalog::placeholders($type);
            $unknown = array_values(array_diff(EmailTemplateRenderer::placeholdersIn($value), $allowed));

            if ($unknown !== []) {
                $fail(__('email.validation.unknown_placeholder', [
                    'placeholders' => implode(', ', array_map(fn (string $key): string => '{'.$key.'}', $unknown)),
                ]));
            }
        };
    }
}
