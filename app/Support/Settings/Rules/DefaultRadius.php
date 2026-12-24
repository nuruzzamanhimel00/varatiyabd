<?php

namespace App\Support\Settings\Rules;

use App\Services\Settings;
use App\Support\Settings\Groups\MapGroup;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The default search radius must be one of the radius options (submitted together, or stored).
 */
final class DefaultRadius implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $list = array_key_exists('radius_options', $this->data)
            ? ($this->data['radius_options'] ?: MapGroup::DEFAULT_RADIUS_OPTIONS)
            : app(Settings::class)->string('map', 'radius_options');

        $options = is_string($list) ? RadiusList::parse($list) : null;

        // An invalid list reports its own error.
        if ($options !== null && is_numeric($value) && ! in_array((int) $value, $options, true)) {
            $fail('settings.map.default_radius')->translate(['options' => implode(', ', $options)]);
        }
    }
}
