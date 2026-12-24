import type {
    ExpressionSpecification,
    LayerSpecification,
    StyleSpecification,
    SymbolLayerSpecification,
} from 'maplibre-gl';
import type { MapPageConfig, MapStyleId } from '@/types/map';
import type { Locale } from '@/types/shared';

export type RasterFallback = { tileUrl: string; attribution: string };

/** Camera tilt of the 3D style, and the zoom from which buildings are worth showing. */
export const TILT_3D = 55;
export const MIN_ZOOM_3D = 15.5;

const STORAGE_KEY = 'vbd.map.style';

/** The visitor's last choice when it is still offered, otherwise the admin's default. */
export function initialStyle(config: MapPageConfig): MapStyleId {
    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);
        const match = config.styles.find((id) => id === stored);

        return match ?? config.defaultStyle;
    } catch {
        return config.defaultStyle;
    }
}

export function rememberStyle(id: MapStyleId): void {
    try {
        window.localStorage.setItem(STORAGE_KEY, id);
    } catch {
        // Private mode: the choice just lasts for this visit.
    }
}

/** Leaflet style templates (`{s}`, `{r}`) as the plain tile URLs MapLibre expects. */
export function rasterTiles(template: string): string[] {
    const url = template.replace('{r}', '');

    return url.includes('{s}')
        ? ['a', 'b', 'c'].map((subdomain) => url.replace('{s}', subdomain))
        : [url];
}

export function rasterStyle(raster: RasterFallback): StyleSpecification {
    return {
        version: 8,
        sources: {
            raster: {
                type: 'raster',
                tiles: rasterTiles(raster.tileUrl),
                tileSize: 256,
                maxzoom: 19,
                attribution: raster.attribution,
            },
        },
        layers: [{ id: 'raster', type: 'raster', source: 'raster' }],
    };
}

function isNameLabel(
    layer: LayerSpecification,
): layer is SymbolLayerSpecification {
    return (
        layer.type === 'symbol' &&
        JSON.stringify(layer.layout?.['text-field'] ?? '').includes('name')
    );
}

const LABEL_FIELDS: Record<Locale, string[]> = {
    // In Bangladesh the plain OSM `name` is normally the Bangla one.
    bn: ['name:bn', 'name', 'name:latin'],
    en: ['name:en', 'name_en', 'name:latin', 'name'],
};

/** Name labels in the visitor's language instead of the provider's "Latin + local" pairs. */
export function withLabels(
    style: StyleSpecification,
    locale: Locale,
): StyleSpecification {
    return {
        ...style,
        layers: style.layers.map((layer) =>
            isNameLabel(layer)
                ? {
                      ...layer,
                      layout: {
                          ...layer.layout,
                          'text-field': [
                              'coalesce',
                              ...LABEL_FIELDS[locale].map((field) => [
                                  'get',
                                  field,
                              ]),
                              '',
                          ] as unknown as ExpressionSpecification,
                          // Letter spacing would break the line that joins Bangla letters.
                          ...(locale === 'bn'
                              ? { 'text-letter-spacing': 0 }
                              : {}),
                      },
                  }
                : layer,
        ),
    };
}

/** Show or hide the extruded buildings (only the street style has them). */
export function withBuildings3d(
    style: StyleSpecification,
    visible: boolean,
): StyleSpecification {
    return {
        ...style,
        layers: style.layers.map((layer) =>
            layer.type === 'fill-extrusion'
                ? {
                      ...layer,
                      layout: {
                          ...layer.layout,
                          visibility: visible ? 'visible' : 'none',
                      },
                  }
                : layer,
        ),
    };
}

/** Satellite pictures with the street style's names on top. */
export function hybridStyle(
    street: StyleSpecification,
    satellite: { url: string; attribution: string },
): StyleSpecification {
    return {
        ...street,
        sources: {
            ...street.sources,
            satellite: {
                type: 'raster',
                tiles: rasterTiles(satellite.url),
                tileSize: 256,
                maxzoom: 19,
                attribution: satellite.attribution,
            },
        },
        layers: [
            { id: 'satellite', type: 'raster', source: 'satellite' },
            ...street.layers.filter(isNameLabel).map((layer) => ({
                ...layer,
                paint: {
                    ...layer.paint,
                    'text-color': '#ffffff',
                    'text-halo-color': 'rgba(0, 0, 0, 0.75)',
                    'text-halo-width': 1.5,
                },
            })),
        ],
    };
}

async function fetchStyle(
    url: string,
    locale: Locale,
    signal: AbortSignal,
): Promise<StyleSpecification> {
    const response = await fetch(url, { signal });

    if (!response.ok) {
        throw new Error(`Map style request failed (${response.status})`);
    }

    return withLabels((await response.json()) as StyleSpecification, locale);
}

/** Build the style for a menu choice. Rejects when its provider cannot be reached. */
export async function loadStyle(
    id: MapStyleId,
    config: MapPageConfig,
    raster: RasterFallback,
    locale: Locale,
    signal: AbortSignal,
): Promise<StyleSpecification> {
    switch (id) {
        case 'standard':
            return rasterStyle(raster);
        case 'light':
        case 'dark':
            return fetchStyle(config.vector[id], locale, signal);
        case 'satellite': {
            const street = await fetchStyle(
                config.vector.street,
                locale,
                signal,
            );

            return config.satellite
                ? hybridStyle(street, config.satellite)
                : withBuildings3d(street, false);
        }
        case 'street':
        case '3d':
            return withBuildings3d(
                await fetchStyle(config.vector.street, locale, signal),
                id === '3d',
            );
    }
}
