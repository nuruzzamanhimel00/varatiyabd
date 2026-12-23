<?php

namespace App\Http\Requests\Support;

use App\Enums\TicketCategory;
use App\Models\Property;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    use TicketBodyRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->cleanText('subject');
        $this->cleanText('description');

        if ($this->input('property_id') === '') {
            $this->merge(['property_id' => null]);
        }
    }

    /**
     * Priority, status and assignee are never accepted from a member.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(TicketCategory::class)],
            'subject' => ['required', 'string', 'min:3', 'max:'.(int) config('support.tickets.subject_max')],
            'description' => ['required', 'string', 'min:10', 'max:'.(int) config('support.tickets.description_max')],
            'property_id' => ['nullable', 'integer', $this->referenceableProperty()],
            ...$this->attachmentRules(),
        ];
    }

    public function category(): TicketCategory
    {
        return TicketCategory::from((string) $this->validated('category'));
    }

    public function propertyId(): ?int
    {
        $id = $this->validated('property_id');

        return $id === null ? null : (int) $id;
    }

    /**
     * A listing can be referenced when it is public or the member's own, so
     * a ticket cannot be used to probe for unpublished listings.
     */
    private function referenceableProperty(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            /** @var User $user */
            $user = $this->user();

            $found = Property::query()->whereKey($value)->publiclyVisible()->exists()
                || Property::query()->whereKey($value)->where('user_id', $user->getKey())->exists();

            if (! $found) {
                $fail(__('support.ticket.property_missing'));
            }
        };
    }
}
