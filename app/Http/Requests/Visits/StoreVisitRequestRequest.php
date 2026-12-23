<?php

namespace App\Http\Requests\Visits;

use App\Http\Requests\Visits\Concerns\CleansFreeText;
use App\Http\Requests\Visits\Concerns\ValidatesVisitSlot;
use App\Models\User;
use App\Services\VisitWorkflow;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreVisitRequestRequest extends FormRequest
{
    use CleansFreeText, ValidatesVisitSlot;

    public const MESSAGE_MAX = 1000;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->cleanText('message');
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'preferred_date' => $this->dateRules(),
            'preferred_time' => $this->timeRules(),
            'message' => ['nullable', 'string', 'max:'.self::MESSAGE_MAX],
            'share_phone' => ['nullable', 'boolean'],
            'buyer_phone' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateSlotNotPast($validator, 'preferred_date', 'preferred_time'),
            fn (Validator $validator) => $this->validatePhone($validator),
        ];
    }

    /**
     * The visit data for {@see VisitWorkflow::request()}. The
     * buyer's phone is only stored when they chose to share it (their own
     * account number unless they typed another).
     *
     * @return array{preferred_date: string, preferred_time: string, message: string|null, buyer_phone: string|null}
     */
    public function visitData(): array
    {
        return [
            'preferred_date' => $this->string('preferred_date')->toString(),
            'preferred_time' => $this->string('preferred_time')->toString(),
            'message' => $this->validated('message'),
            'buyer_phone' => $this->sharedPhone(),
        ];
    }

    private function validatePhone(Validator $validator): void
    {
        if (! $this->boolean('share_phone') || $validator->errors()->has('buyer_phone')) {
            return;
        }

        if ($this->sharedPhone() === null) {
            $validator->errors()->add('buyer_phone', __('visits.validation.phone_invalid'));
        }
    }

    private function sharedPhone(): ?string
    {
        if (! $this->boolean('share_phone')) {
            return null;
        }

        /** @var User $user */
        $user = $this->user();
        $typed = $this->input('buyer_phone');

        if (is_string($typed) && trim($typed) !== '') {
            return User::normalizePhone($typed);
        }

        return User::normalizePhone($user->phone);
    }
}
