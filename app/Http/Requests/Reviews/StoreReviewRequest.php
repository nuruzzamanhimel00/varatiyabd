<?php

namespace App\Http\Requests\Reviews;

use App\Http\Requests\Reviews\Concerns\CleansReviewText;
use App\Models\Review;
use App\Services\Reviews\Reviews;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    use CleansReviewText;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->cleanFields(['title', 'body']);
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        $min = app(Reviews::class)->minTextLength();

        return [
            'rating' => ['required', 'integer', 'between:'.Review::MIN_RATING.','.Review::MAX_RATING],
            'title' => ['nullable', 'string', 'max:'.Review::TITLE_MAX],
            'body' => ['required', 'string', 'min:'.max(1, $min), 'max:'.Review::BODY_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.min' => __('reviews.validation.body_min', ['min' => app(Reviews::class)->minTextLength()]),
        ];
    }

    /**
     * @return array{rating: int, title: string|null, body: string}
     */
    public function reviewData(): array
    {
        return [
            'rating' => (int) $this->validated('rating'),
            'title' => $this->validated('title'),
            'body' => (string) $this->validated('body'),
        ];
    }
}
