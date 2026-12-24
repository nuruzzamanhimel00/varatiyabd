<?php

namespace App\Services\Map;

use App\Services\Settings;
use App\Support\Settings\Groups\MapGroup;
use App\Support\Settings\Rules\RadiusList;

/**
 * The one place that answers "how is the map set up": admin settings (`map` group)
 * combined with the deployment's tile providers (`varatiya.map`).
 */
final readonly class MapSettings
{
    /** Every known style; `street` cannot be switched off, so there is always a map. */
    public const STYLES = ['street', 'light', 'dark', '3d', 'standard', 'satellite'];

    public function __construct(private Settings $settings) {}

    public function enabled(): bool
    {
        return $this->settings->bool('map', 'enabled');
    }

    /** Hospitals, schools, mosques and so on, on the map. */
    public function showsPlaces(): bool
    {
        return $this->settings->bool('map', 'poi');
    }

    /** Directions need the admin's switch and a routing server. */
    public function directionsEnabled(): bool
    {
        return $this->enabled() && $this->settings->bool('map', 'directions') && filled(config('varatiya.routing.url'));
    }

    /**
     * @return array{0: float, 1: float} Latitude, longitude.
     */
    public function center(): array
    {
        return [
            (float) $this->settings->string('map', 'center_lat'),
            (float) $this->settings->string('map', 'center_lng'),
        ];
    }

    public function zoom(): int
    {
        return (int) $this->settings->int('map', 'zoom');
    }

    /**
     * @return non-empty-list<int> Kilometres, ascending.
     */
    public function radiusOptions(): array
    {
        return RadiusList::parse((string) $this->settings->string('map', 'radius_options'))
            ?? RadiusList::parse(MapGroup::DEFAULT_RADIUS_OPTIONS)
            ?? [MapGroup::DEFAULT_RADIUS];
    }

    /**
     * Always one of {@see self::radiusOptions()}: the closest one if the stored value is not listed.
     */
    public function defaultRadius(): int
    {
        $wanted = (int) $this->settings->int('map', 'default_radius');
        $options = $this->radiusOptions();

        usort($options, static fn (int $a, int $b): int => abs($a - $wanted) <=> abs($b - $wanted));

        return $options[0];
    }

    /**
     * Styles the visitor may choose, in menu order. The satellite one only exists when its provider is configured.
     *
     * @return non-empty-list<string>
     */
    public function styles(): array
    {
        $styles = ['street'];

        foreach (array_slice(self::STYLES, 1) as $style) {
            if ($this->settings->bool('map', 'style_'.$style) && ($style !== 'satellite' || $this->satelliteUrl() !== null)) {
                $styles[] = $style;
            }
        }

        return $styles;
    }

    public function defaultStyle(): string
    {
        $style = (string) $this->settings->string('map', 'default_style');

        return in_array($style, $this->styles(), true) ? $style : 'street';
    }

    /**
     * Everything the map page needs to draw the base map. The satellite key is part of its tile URL,
     * so it must be a browser key restricted to this site's domain.
     *
     * @return array{styles: list<string>, defaultStyle: string, clustering: bool, directions: bool, poi: array{tiles: string}|null, vector: array{street: string, light: string, dark: string}, satellite: array{url: string, attribution: string}|null}
     */
    public function forMapPage(): array
    {
        $styles = $this->styles();
        $satellite = in_array('satellite', $styles, true) ? $this->satelliteUrl() : null;

        return [
            'styles' => $styles,
            'defaultStyle' => $this->defaultStyle(),
            'clustering' => $this->settings->bool('map', 'clustering'),
            'directions' => $this->directionsEnabled(),
            'poi' => $this->showsPlaces() ? ['tiles' => (string) config('varatiya.map.poi_tiles')] : null,
            'vector' => [
                'street' => (string) config('varatiya.map.vector.street'),
                'light' => (string) config('varatiya.map.vector.light'),
                'dark' => (string) config('varatiya.map.vector.dark'),
            ],
            'satellite' => $satellite === null ? null : [
                'url' => $satellite,
                'attribution' => (string) config('varatiya.map.satellite.attribution'),
            ],
        ];
    }

    /**
     * Scheme and host of every configured tile provider, for the Content-Security-Policy.
     * The `{s}` subdomain placeholder is widened to `*`.
     *
     * @return list<string>
     */
    public static function providerOrigins(): array
    {
        $urls = [
            config('varatiya.map.tile_url'),
            config('varatiya.map.vector.street'),
            config('varatiya.map.vector.light'),
            config('varatiya.map.vector.dark'),
            config('varatiya.map.poi_tiles'),
            filled(config('varatiya.map.satellite.key')) ? config('varatiya.map.satellite.url') : null,
            ...explode(',', (string) config('varatiya.map.extra_origins')),
        ];

        $origins = [];

        foreach ($urls as $url) {
            if (preg_match('#^(https?://[^/\s;]+)#i', trim((string) $url), $matches) === 1) {
                $origins[] = str_replace('{s}', '*', $matches[1]);
            }
        }

        return array_values(array_unique($origins));
    }

    private function satelliteUrl(): ?string
    {
        $key = (string) config('varatiya.map.satellite.key');

        return $key === '' ? null : str_replace('{key}', rawurlencode($key), (string) config('varatiya.map.satellite.url'));
    }
}
