<?php

namespace App\Http\Requests\Engagement;

use App\Enums\InquiryContactType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInquiryRequest extends FormRequest
{
    public const MESSAGE_MIN = 10;

    public const MESSAGE_MAX = 1000;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('message'))) {
            $this->merge(['message' => trim(strip_tags($this->input('message')))]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        $isForm = $this->input('contact_type') === InquiryContactType::Form->value;

        return [
            'contact_type' => ['required', Rule::enum(InquiryContactType::class)],
            'message' => $isForm
                ? ['required', 'string', 'min:'.self::MESSAGE_MIN, 'max:'.self::MESSAGE_MAX]
                : ['nullable', 'string', 'max:'.self::MESSAGE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => __('engagement.inquiry.validation.message_required'),
            'message.min' => __('engagement.inquiry.validation.message_min', ['min' => self::MESSAGE_MIN]),
            'message.max' => __('engagement.inquiry.validation.message_max', ['max' => self::MESSAGE_MAX]),
        ];
    }

    public function contactType(): InquiryContactType
    {
        return InquiryContactType::from((string) $this->validated('contact_type'));
    }
}
