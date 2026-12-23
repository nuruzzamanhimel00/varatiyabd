<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A public reply from the ticket owner.
 */
class ReplyTicketRequest extends FormRequest
{
    use TicketBodyRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->cleanText('body');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:'.(int) config('support.tickets.message_max')],
            ...$this->attachmentRules(),
        ];
    }
}
