<?php

namespace App\Http\Requests\Reviews\Concerns;

/**
 * Reviews, reports, replies and moderator notes are plain text: markup is
 * stripped, whitespace trimmed and an empty value becomes null.
 */
trait CleansReviewText
{
    /**
     * @param  list<string>  $fields
     */
    protected function cleanFields(array $fields): void
    {
        foreach ($fields as $field) {
            if (is_string($this->input($field))) {
                $text = trim(strip_tags(str_replace("\r\n", "\n", $this->input($field))));

                $this->merge([$field => $text === '' ? null : $text]);
            }
        }
    }
}
