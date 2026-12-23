<?php

namespace App\Http\Requests\Reviews;

use App\Http\Requests\Reviews\Concerns\CleansReviewText;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A moderator's note on a review or report action. Required when rejecting a
 * review (the reviewer is told why), optional otherwise.
 */
class ModerationNoteRequest extends FormRequest
{
    use CleansReviewText;

    public const NOTE_MAX = 500;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->cleanFields(['note']);
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        $required = $this->routeIs('admin.reviews.reject', 'en.admin.reviews.reject');

        return [
            'note' => [$required ? 'required' : 'nullable', 'string', 'max:'.self::NOTE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['note.required' => __('reviews.moderation.reason_required')];
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) ? $note : null;
    }
}
