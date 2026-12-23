<?php

namespace App\Http\Requests\Visits\Concerns;

use App\Services\VisitWorkflow;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

/**
 * Shared rules for a visit date and time: a real date from today up to 30
 * days ahead (counted in Bangladesh time) and a time between 08:00 and 21:00
 * that is not already past.
 */
trait ValidatesVisitSlot
{
    /**
     * @return array<int, ValidationRule|string>
     */
    protected function dateRules(): array
    {
        $today = VisitWorkflow::today();

        return [
            'required',
            'date_format:Y-m-d',
            'after_or_equal:'.$today->toDateString(),
            'before_or_equal:'.$today->addDays(VisitWorkflow::WINDOW_DAYS)->toDateString(),
        ];
    }

    /**
     * @return array<int, ValidationRule|string>
     */
    protected function timeRules(): array
    {
        return [
            'required',
            'date_format:H:i',
            'regex:/^(0[89]|1\d|20):[0-5]\d$|^21:00$/',
        ];
    }

    protected function validateSlotNotPast(Validator $validator, string $dateField, string $timeField): void
    {
        if ($validator->errors()->hasAny([$dateField, $timeField])) {
            return;
        }

        $date = $this->string($dateField)->toString();
        $time = $this->string($timeField)->toString();

        if (! VisitWorkflow::isBookableSlot($date, $time)) {
            $validator->errors()->add($timeField, __('visits.validation.time_past'));
        }
    }
}
