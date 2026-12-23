<?php

namespace App\Http\Requests\Support;

use App\Models\User;
use App\Services\Support\AttachmentStorage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * The public Contact Us form (SRS 13.1). `website` is the honeypot and
 * `form_token` the signed render timestamp; both are checked by the controller.
 */
class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->clean('name'),
            'email' => is_string($this->input('email')) ? Str::lower(trim($this->input('email'))) : $this->input('email'),
            'phone' => is_string($this->input('phone'))
                ? (User::normalizePhone($this->input('phone')) ?? trim($this->input('phone')))
                : $this->input('phone'),
            'subject' => $this->clean('subject'),
            'message' => $this->clean('message'),
        ]);

        if ($this->input('phone') === '') {
            $this->merge(['phone' => null]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'subject' => ['required', 'string', 'min:3', 'max:'.(int) config('support.contact.subject_max')],
            'message' => ['required', 'string', 'min:10', 'max:'.(int) config('support.contact.message_max')],
            'attachment' => ['nullable', ...AttachmentStorage::fileRules()],
            'website' => ['nullable', 'string', 'max:255'],
            'form_token' => ['nullable', 'string', 'max:1000'],
        ];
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

    public function honeypotFilled(): bool
    {
        return filled($this->input('website'));
    }

    private function clean(string $key): mixed
    {
        $value = $this->input($key);

        return is_string($value) ? trim(strip_tags($value)) : $value;
    }
}
