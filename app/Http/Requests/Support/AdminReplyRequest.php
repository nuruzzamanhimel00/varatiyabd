<?php

namespace App\Http\Requests\Support;

use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A public reply from an admin, optionally choosing the next ticket status.
 */
class AdminReplyRequest extends FormRequest
{
    use TicketBodyRules;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->cleanText('body');

        if ($this->input('status') === '') {
            $this->merge(['status' => null]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:'.(int) config('support.tickets.message_max')],
            'status' => ['nullable', Rule::enum(TicketStatus::class)->only(TicketStatus::adminReplyChoices())],
            ...$this->attachmentRules(),
        ];
    }

    public function status(): ?TicketStatus
    {
        $status = $this->validated('status');

        return is_string($status) ? TicketStatus::from($status) : null;
    }
}
