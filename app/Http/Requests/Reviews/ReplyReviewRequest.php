<?php

namespace App\Http\Requests\Reviews;

use App\Http\Requests\Reviews\Concerns\CleansReviewText;
use App\Models\Review;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReplyReviewRequest extends FormRequest
{
    use CleansReviewText;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->cleanFields(['body']);
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:'.Review::REPLY_MAX],
        ];
    }
}
