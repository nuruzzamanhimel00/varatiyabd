<?php

namespace App\Http\Requests\Public;

use App\Enums\TravelMode;
use App\Services\Search\GeoDistance;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `points` is "lat,lng;lat,lng": start, up to three stops, destination, all in Bangladesh.
 */
class MapRouteRequest extends FormRequest
{
    use FailsAsJson;

    public const MAX_POINTS = 5;

    private const PAIR = '-?\d{1,3}(?:\.\d{1,12})?,-?\d{1,3}(?:\.\d{1,12})?';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::enum(TravelMode::class)],
            'points' => [
                'bail',
                'required',
                'string',
                'max:200',
                'regex:/^'.self::PAIR.'(?:;'.self::PAIR.'){1,'.(self::MAX_POINTS - 1).'}$/D',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $this->checkPoints(self::parse((string) $value), $fail);
                },
            ],
        ];
    }

    public function mode(): TravelMode
    {
        return TravelMode::from((string) $this->validated('mode'));
    }

    /**
     * @return non-empty-list<array{lat: float, lng: float}>
     */
    public function points(): array
    {
        return self::parse((string) $this->validated('points'));
    }

    /**
     * @param  non-empty-list<array{lat: float, lng: float}>  $points
     */
    private function checkPoints(array $points, Closure $fail): void
    {
        $km = 0.0;

        foreach ($points as $index => $point) {
            if ($point['lat'] < 20.3 || $point['lat'] > 26.8 || $point['lng'] < 87.9 || $point['lng'] > 92.8) {
                $fail(__('discovery.route.outside'));

                return;
            }

            if ($index > 0) {
                $km += GeoDistance::between($points[$index - 1]['lat'], $points[$index - 1]['lng'], $point['lat'], $point['lng']);
            }
        }

        $mode = TravelMode::tryFrom((string) $this->query('mode'));

        if ($mode !== null && $km > $mode->maxKm()) {
            $fail(__('discovery.route.too_far'));
        }
    }

    /**
     * @return non-empty-list<array{lat: float, lng: float}>
     */
    private static function parse(string $value): array
    {
        return array_map(static function (string $pair): array {
            [$lat, $lng] = array_map(floatval(...), explode(',', $pair));

            return ['lat' => $lat, 'lng' => $lng];
        }, explode(';', $value));
    }
}
