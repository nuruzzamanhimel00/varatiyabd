<?php

namespace App\Http\Requests\Visits;

use App\Enums\VisitStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexVisitRequestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'tab' => ['nullable', Rule::in(['received', 'sent'])],
            'status' => ['nullable', Rule::enum(VisitStatus::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Sellers land on what they received; everyone else on what they sent.
     */
    public function tab(): string
    {
        $tab = $this->validated('tab');

        if (is_string($tab)) {
            return $tab;
        }

        return $this->user()?->isSeller() ? 'received' : 'sent';
    }

    public function statusFilter(): ?VisitStatus
    {
        $status = $this->validated('status');

        return is_string($status) ? VisitStatus::tryFrom($status) : null;
    }
}
