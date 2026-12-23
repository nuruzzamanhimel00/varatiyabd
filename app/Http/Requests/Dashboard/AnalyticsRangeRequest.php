<?php

namespace App\Http\Requests\Dashboard;

use App\Services\AdminAnalytics;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The analytics date range (`?range=7|30|90`). Anything else falls back to the
 * default instead of failing, so a stale bookmark still opens the page.
 */
class AnalyticsRangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['range' => AdminAnalytics::normaliseRange($this->query('range'))]);
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'range' => ['required', 'integer', Rule::in(AdminAnalytics::RANGES)],
        ];
    }

    public function range(): int
    {
        return (int) $this->validated('range');
    }
}
