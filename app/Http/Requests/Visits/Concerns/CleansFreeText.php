<?php

namespace App\Http\Requests\Visits\Concerns;

/**
 * Trims a free-text field, strips markup and turns an empty value into null.
 */
trait CleansFreeText
{
    protected function cleanText(string $field): void
    {
        if (is_string($this->input($field))) {
            $text = trim(strip_tags($this->input($field)));

            $this->merge([$field => $text === '' ? null : $text]);
        }
    }
}
