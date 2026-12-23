<?php

namespace App\Http\Requests\Places;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The CSV upload of the dry run. Size is capped here; the row cap is applied
 * while reading the file.
 */
class PlaceImportRequest extends FormRequest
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
        return [
            'file' => ['required', 'file', 'extensions:csv,txt', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel', 'max:'.(int) config('places.import.max_kb', 512)],
        ];
    }
}
