<?php

namespace App\Http\Requests\Reviews;

use App\Enums\ReviewReportReason;
use App\Http\Requests\Reviews\Concerns\CleansReviewText;
use App\Models\ReviewReport;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportReviewRequest extends FormRequest
{
    use CleansReviewText;

    public function authorize(): bool
    {
        return $this->user() !== null;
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
        return [
            'reason' => ['required', Rule::enum(ReviewReportReason::class)],
            'note' => ['nullable', 'string', 'max:'.ReviewReport::NOTE_MAX],
        ];
    }

    public function reason(): ReviewReportReason
    {
        return ReviewReportReason::from((string) $this->validated('reason'));
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) ? $note : null;
    }
}
