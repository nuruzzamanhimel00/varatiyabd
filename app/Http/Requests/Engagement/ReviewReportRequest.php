<?php

namespace App\Http\Requests\Engagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Moderator note when resolving (required) or dismissing (optional) a report.
 */
class ReviewReportRequest extends FormRequest
{
    public const NOTE_MAX = 1000;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        $resolving = $this->routeIs('admin.reports.resolve', 'en.admin.reports.resolve');

        return [
            'note' => [$resolving ? 'required' : 'nullable', 'string', 'max:'.self::NOTE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => __('engagement.report.note_required'),
        ];
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) && trim($note) !== '' ? trim($note) : null;
    }
}
