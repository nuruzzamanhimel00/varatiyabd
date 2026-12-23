<?php

namespace App\Http\Requests\Places;

use Illuminate\Foundation\Http\FormRequest;

class RejectPlaceRequest extends FormRequest
{
    use ValidatesPlaceFields;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:3', 'max:500']];
    }
}
