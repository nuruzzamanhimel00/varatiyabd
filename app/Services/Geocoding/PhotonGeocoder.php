<?php

namespace App\Services\Geocoding;

use App\Services\Search\GeoDistance;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Road and address search through a Photon server (OpenStreetMap data), limited to Bangladesh.
 *
 * Browsers never talk to Photon: only the typed text is sent, from this server. Answers are
 * cached; after a failure Photon is left alone for a minute, so a provider that is down costs
 * visitors one short wait at most. Every failure means "no address results", never an error.
 *
 * @phpstan-type Address array{name: string, detail: string|null, type: string, latitude: float, longitude: float}
 */
final class PhotonGeocoder
{
    /** West, south, east, north. */
    private const BANGLADESH = '88.0,20.5,92.7,26.7';

    private const PAUSE_KEY = 'varatiya:geocoding:paused';

    private const PAUSE_SECONDS = 60;

    private const LIMIT_KEY = 'varatiya:geocoding:requests';

    /** OpenStreetMap splits a road into many pieces; same-named hits this close are one road. */
    private const SAME_PLACE_KM = 3.0;

    public const MIN_CHARS = 3;

    public function enabled(): bool
    {
        return filled(config('varatiya.geocoding.url'));
    }

    /**
     * @return list<Address>
     */
    public function search(string $text, string $locale): array
    {
        $text = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));

        if (! $this->enabled() || mb_strlen($text) < self::MIN_CHARS) {
            return [];
        }

        $key = 'varatiya:geocoding:'.$locale.':'.hash('xxh128', $text);
        $cached = Cache::get($key);

        if (is_array($cached)) {
            /** @var list<Address> $cached */
            return $cached;
        }

        if (Cache::has(self::PAUSE_KEY)) {
            return [];
        }

        // One limit for the whole site: the public server blocks whoever asks too much.
        if (! RateLimiter::attempt(self::LIMIT_KEY, max(1, (int) config('varatiya.geocoding.max_per_minute', 60)), static fn (): bool => true)) {
            return [];
        }

        $features = $this->fetch($text, $locale);

        if ($features === null) {
            Cache::put(self::PAUSE_KEY, true, self::PAUSE_SECONDS);

            return [];
        }

        $addresses = $this->addresses($features);

        Cache::put($key, $addresses, now()->addHours((int) config('varatiya.geocoding.cache_hours', 24)));

        return $addresses;
    }

    /**
     * @return array<mixed>|null Null when Photon did not answer properly.
     */
    private function fetch(string $text, string $locale): ?array
    {
        try {
            $response = Http::acceptJson()
                ->connectTimeout(2)
                ->timeout((int) config('varatiya.geocoding.timeout', 5))
                ->get((string) config('varatiya.geocoding.url'), [
                    'q' => $text,
                    'limit' => 10,
                    // `default` is the local name, which is Bangla for most places here.
                    'lang' => $locale === 'en' ? 'en' : 'default',
                    'bbox' => self::BANGLADESH,
                ]);
        } catch (ConnectionException) {
            Log::warning('Address search provider could not be reached.');

            return null;
        }

        $features = $response->successful() ? $response->json('features') : null;

        if (! is_array($features)) {
            Log::warning('Address search provider gave an unusable answer.', ['status' => $response->status()]);

            return null;
        }

        return $features;
    }

    /**
     * @param  array<mixed>  $features
     * @return list<Address>
     */
    private function addresses(array $features): array
    {
        $addresses = [];

        foreach ($features as $feature) {
            $address = $this->address($feature);

            if ($address === null) {
                continue;
            }

            foreach ($addresses as $known) {
                if ($known['name'] === $address['name']
                    && GeoDistance::between($known['latitude'], $known['longitude'], $address['latitude'], $address['longitude']) < self::SAME_PLACE_KM) {
                    continue 2;
                }
            }

            $addresses[] = $address;
        }

        return $addresses;
    }

    /**
     * @return Address|null
     */
    private function address(mixed $feature): ?array
    {
        $longitude = data_get($feature, 'geometry.coordinates.0');
        $latitude = data_get($feature, 'geometry.coordinates.1');

        if (! is_numeric($latitude) || ! is_numeric($longitude) || data_get($feature, 'properties.countrycode') !== 'BD') {
            return null;
        }

        $road = trim($this->text($feature, 'housenumber').' '.$this->text($feature, 'street'));
        $name = $this->text($feature, 'name') ?: $road;

        if ($name === '') {
            return null;
        }

        $detail = array_filter(
            array_unique([
                $road,
                $this->text($feature, 'locality'),
                $this->text($feature, 'district'),
                $this->text($feature, 'city'),
                $this->text($feature, 'state'),
            ]),
            static fn (string $part): bool => $part !== '' && $part !== $name,
        );

        return [
            'name' => mb_substr($name, 0, 120),
            'detail' => $detail === [] ? null : mb_substr(implode(', ', array_slice($detail, 0, 3)), 0, 160),
            'type' => match ($this->text($feature, 'type')) {
                'street' => 'road',
                'locality', 'district', 'city', 'county', 'state' => 'area',
                default => 'place',
            },
            'latitude' => round((float) $latitude, 6),
            'longitude' => round((float) $longitude, 6),
        ];
    }

    private function text(mixed $feature, string $property): string
    {
        $value = data_get($feature, 'properties.'.$property);

        return is_string($value) ? trim($value) : '';
    }
}
