<?php

namespace App\Support\Settings;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * One allowlisted setting. Only keys declared by a {@see SettingGroup} exist.
 *
 * Types: `string`, `text` (multi-line), `int`, `bool`, `url`, `email`.
 * The label for the admin form is the translation key `settings.<group>.<key>`
 * (hint: `settings.<group>.<key>.hint`) in the `settings` module files.
 */
final readonly class SettingDefinition
{
    /**
     * @param  list<string|ValidationRule>  $rules  Laravel rules for the non-empty value.
     * @param  bool  $public  Included in the public Inertia `settings` prop (never put secrets here).
     * @param  bool  $sensitive  Stored encrypted, never sent back to the browser, masked in the audit log.
     * @param  list<string>  $options  Fixed choices: the admin form shows a select (labels: `settings.<group>.<key>.option.<value>`).
     */
    public function __construct(
        public string $group,
        public string $key,
        public string $type,
        public string|int|bool|null $default = null,
        public array $rules = [],
        public bool $public = false,
        public bool $sensitive = false,
        public array $options = [],
    ) {}

    public function path(): string
    {
        return $this->group.'.'.$this->key;
    }
}
