<?php

namespace App\Http\Requests\Visits;

use App\Http\Requests\Visits\Concerns\CleansFreeText;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RejectVisitRequestRequest extends FormRequest
{
    use CleansFreeText;

    public const NOTE_MAX = 500;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->cleanText('note');
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:'.self::NOTE_MAX],
        ];
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) ? $note : null;
    }
}
