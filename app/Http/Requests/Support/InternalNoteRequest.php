<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An admin-only note. Text only: internal notes carry no attachments.
 */
class InternalNoteRequest extends FormRequest
{
    use TicketBodyRules;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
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
        ];
    }
}
