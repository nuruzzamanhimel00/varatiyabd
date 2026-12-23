<?php

namespace App\Http\Requests\Visits;

use App\Http\Requests\Visits\Concerns\CleansFreeText;
use App\Http\Requests\Visits\Concerns\ValidatesVisitSlot;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RescheduleVisitRequestRequest extends FormRequest
{
    use CleansFreeText, ValidatesVisitSlot;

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
            'suggested_date' => $this->dateRules(),
            'suggested_time' => $this->timeRules(),
            'note' => ['nullable', 'string', 'max:'.self::NOTE_MAX],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateSlotNotPast($validator, 'suggested_date', 'suggested_time'),
        ];
    }

    public function suggestedDate(): string
    {
        return $this->string('suggested_date')->toString();
    }

    public function suggestedTime(): string
    {
        return $this->string('suggested_time')->toString();
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return is_string($note) ? $note : null;
    }
}
