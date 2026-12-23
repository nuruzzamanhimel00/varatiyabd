<?php

namespace App\Http\Requests\Support;

use App\Services\Support\AttachmentStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

/**
 * Shared pieces of the ticket request classes: text clean-up, the attachment
 * rules and the localised attribute and message dictionaries.
 */
trait TicketBodyRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function attachmentRules(): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:'.(int) config('support.attachments.max_per_message')],
            'attachments.*' => ['required', ...AttachmentStorage::fileRules()],
        ];
    }

    protected function cleanText(string $key): void
    {
        $value = $this->input($key);

        if (is_string($value)) {
            $this->merge([$key => trim(strip_tags($value))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        /** @var array<string, string> $attributes */
        $attributes = __('support.attributes');

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        /** @var array<string, string> $messages */
        $messages = __('support.validation');

        return $messages;
    }

    /**
     * @return list<UploadedFile>
     */
    public function uploadedAttachments(): array
    {
        return array_values(Arr::wrap($this->file('attachments')));
    }
}
