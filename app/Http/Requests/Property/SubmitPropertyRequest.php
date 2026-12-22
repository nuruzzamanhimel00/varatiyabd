<?php

namespace App\Http\Requests\Property;

use App\Models\Property;
use App\Services\PropertyWorkflow;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmitPropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('submit', $this->route('property')) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The listing must be complete before it goes to review.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Property $property */
                $property = $this->route('property');

                foreach (app(PropertyWorkflow::class)->submissionBlockers($property) as $key => $message) {
                    $validator->errors()->add($key, $message);
                }
            },
        ];
    }
}
