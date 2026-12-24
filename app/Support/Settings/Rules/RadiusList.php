<?php

namespace App\Support\Settings\Rules;

use App\Services\Settings;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A comma separated list of whole kilometres ("1, 3, 5, 10") that contains the default radius.
 */
final class RadiusList implements DataAwareRule, ValidationRule
{
    public const MIN_KM = 1;

    public const MAX_KM = 100;

    public const MAX_OPTIONS = 10;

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
        $options = is_string($value) ? self::parse($value) : null;

        if ($options === null) {
            $fail('settings.map.radius_list')->translate([
                'min' => (string) self::MIN_KM,
                'max' => (string) self::MAX_KM,
                'count' => (string) self::MAX_OPTIONS,
            ]);

            return;
        }

        $default = $this->data['default_radius'] ?? app(Settings::class)->int('map', 'default_radius');

        if (is_numeric($default) && ! in_array((int) $default, $options, true)) {
            $fail('settings.map.radius_list_default')->translate(['radius' => (string) $default]);
        }
    }

    /**
     * The options in ascending order without duplicates, or null when the text is not a valid list.
     *
     * @return non-empty-list<int>|null
     */
    public static function parse(string $value): ?array
    {
        $value = strtr($value, array_combine(mb_str_split('০১২৩৪৫৬৭৮৯'), str_split('0123456789')));
        $options = [];

        foreach (explode(',', $value) as $part) {
            $part = trim($part);

            if (preg_match('/^\d{1,3}$/', $part) !== 1 || (int) $part < self::MIN_KM || (int) $part > self::MAX_KM) {
                return null;
            }

            $options[] = (int) $part;
        }

        $options = array_values(array_unique($options));
        sort($options);

        return count($options) > self::MAX_OPTIONS ? null : $options;
    }
}
