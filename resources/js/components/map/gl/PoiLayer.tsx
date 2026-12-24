import type { Map as MapLibreMap, PointLike } from 'maplibre-gl';
import { useEffect, useEffectEvent, useState } from 'react';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { fetchJson } from '@/components/discovery/useMapFetch';
import { localizedHref } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { places as placesUrl } from '@/routes/map';
import type { OwnPlace } from '@/types/map';
import type { Locale } from '@/types/shared';
import { POI_GROUPS, poiLook } from '../poi/poiGroups';
import type { PoiGroupId } from '../poi/poiGroups';
import { mergePois, poiFromPlace, poiFromTile, withRoom } from '../poi/pois';
import type { Poi } from '../poi/pois';
import { useGlMap } from './GlMapContext';
import { GlMarker } from './GlMarker';

const OWN_SOURCE = 'vbd-places';
const LAYER = 'vbd-places-load';
const SOURCE_LAYER = 'poi';
/** Map tiles list every place from here on; further out only a few stations. */
const MIN_ZOOM = 14;
const NAMES_ZOOM = 15.5;
const GAP_PX = 34;
const MAX_MARKERS = 80;

/** The place icon of the base map under a click, if there is one. */
export function poiAt(
    map: MapLibreMap,
    { x, y }: { x: number; y: number },
    locale: Locale,
): Poi | null {
    const layers = map
        .getStyle()
        .layers.filter(
            (layer) =>
                layer.type === 'symbol' &&
                layer['source-layer'] === SOURCE_LAYER,
        )
        .map((layer) => layer.id);

    if (layers.length === 0) {
        return null;
    }

    const box: [PointLike, PointLike] = [
        [x - 4, y - 4],
        [x + 4, y + 4],
    ];
    const [hit] = map.queryRenderedFeatures(box, { layers });

    return hit?.geometry.type === 'Point'
        ? poiFromTile(hit.properties, hit.geometry.coordinates, locale)
        : null;
}

export type PoiStatus = 'zoom' | 'loading' | 'none' | 'shown';

export type PoiLayerProps = {
    group: PoiGroupId;
    /** Tiles for styles that have no places of their own (OpenMapTiles). */
    tiles: string;
    selectedKey: string | null;
    onSelect: (poi: Poi) => void;
    onStatus: (status: PoiStatus) => void;
};

/**
 * Places of one kind in the visible map: ours from the server, the rest straight from the
 * map tiles. OpenStreetMap's are only shown, never copied into our database.
 */
export function PoiLayer({
    group,
    tiles,
    selectedKey,
    onSelect,
    onStatus,
}: PoiLayerProps) {
    const map = useGlMap();
    const t = useT();
    const { locale } = useLocale();
    const [own, setOwn] = useState<Poi[]>([]);
    const [shown, setShown] = useState<Poi[]>([]);
    const [view, setView] = useState('');
    const [zoom, setZoom] = useState(() => map.getZoom());

    /** The style's own places when it carries them, so tiles are not loaded twice. */
    const sourceId = useEffectEvent((): string | null => {
        const { sources, layers } = map.getStyle();
        const used = layers.find(
            (layer) =>
                'source-layer' in layer &&
                layer['source-layer'] === SOURCE_LAYER &&
                layer.id !== LAYER,
        );

        if (used && 'source' in used && typeof used.source === 'string') {
            return used.source;
        }

        const same = Object.entries(sources).find(
            ([, source]) => source.type === 'vector' && source.url === tiles,
        );

        return same?.[0] ?? null;
    });

    const prepare = useEffectEvent(() => {
        if (map.getLayer(LAYER)) {
            return;
        }

        const source = sourceId() ?? OWN_SOURCE;

        if (source === OWN_SOURCE && !map.getSource(OWN_SOURCE)) {
            map.addSource(OWN_SOURCE, { type: 'vector', url: tiles });
        }

        // Draws nothing; it makes MapLibre load the places.
        map.addLayer({
            id: LAYER,
            type: 'circle',
            source,
            'source-layer': SOURCE_LAYER,
            paint: { 'circle-radius': 1, 'circle-opacity': 0 },
        });
    });

    const look = useEffectEvent(() => {
        const layer = map.getLayer(LAYER);
        const bounds = map.getBounds();
        const found: Poi[] = [];
        const near = map.getZoom() >= MIN_ZOOM;

        if (near && layer) {
            for (const feature of map.querySourceFeatures(layer.source, {
                sourceLayer: SOURCE_LAYER,
            })) {
                if (
                    feature.geometry.type !== 'Point' ||
                    !bounds.contains(
                        feature.geometry.coordinates as [number, number],
                    )
                ) {
                    continue;
                }

                const poi = poiFromTile(
                    feature.properties,
                    feature.geometry.coordinates,
                    locale,
                );

                if (poi.group === group) {
                    found.push(poi);
                }
            }
        }

        const inView = own.filter((poi) => bounds.contains([poi.lng, poi.lat]));
        const next = withRoom(
            mergePois(inView, found),
            (poi) => map.project([poi.lng, poi.lat]),
            GAP_PX,
            MAX_MARKERS,
        );

        setShown((current) =>
            current.map((poi) => poi.key).join() ===
            next.map((poi) => poi.key).join()
                ? current
                : next,
        );
        setZoom(map.getZoom());
        onStatus(
            next.length > 0 && near
                ? 'shown'
                : !near
                  ? 'zoom'
                  : map.areTilesLoaded()
                    ? 'none'
                    : 'loading',
        );
    });

    const followView = useEffectEvent(() => {
        const bounds = map.getBounds();

        setView(
            [
                bounds.getSouth(),
                bounds.getWest(),
                bounds.getNorth(),
                bounds.getEast(),
            ]
                .map((value) => value.toFixed(3))
                .join(','),
        );
    });

    useEffect(() => {
        const onStyle = () => prepare();
        const onMoved = () => {
            followView();
            look();
        };
        const onIdle = () => look();

        if (map.style?._loaded) {
            prepare();
        }

        onMoved();
        map.on('style.load', onStyle);
        map.on('moveend', onMoved);
        map.on('idle', onIdle);

        return () => {
            map.off('style.load', onStyle);
            map.off('moveend', onMoved);
            map.off('idle', onIdle);

            // The style is already gone when the whole map is being removed.
            if (map.style && map.getLayer(LAYER)) {
                map.removeLayer(LAYER);

                if (map.getSource(OWN_SOURCE)) {
                    map.removeSource(OWN_SOURCE);
                }
            }
        };
    }, [map]);

    useEffect(() => {
        if (view === '') {
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            const url = localizedHref(
                placesUrl.url({
                    query: {
                        bounds: view,
                        categories: POI_GROUPS[group].categories.join(','),
                    },
                }),
                locale,
            );

            fetchJson<{ data: OwnPlace[] }>(url, controller.signal)
                .then(({ data }) => setOwn(data.map(poiFromPlace)))
                // OpenStreetMap's places still show.
                .catch(() => undefined);
        }, 300);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [view, group, locale]);

    useEffect(() => look(), [group, own, locale]);

    return shown.map((poi) => {
        const { icon: Icon, color } = poiLook(poi.group);
        const kind = t(poi.labelKey);
        const selected = poi.key === selectedKey;

        return (
            <GlMarker
                key={poi.key}
                lat={poi.lat}
                lng={poi.lng}
                zIndex={selected ? 3 : 0}
            >
                <button
                    type="button"
                    aria-label={poi.name ? `${poi.name}, ${kind}` : kind}
                    title={poi.name ?? kind}
                    onClick={() => onSelect(poi)}
                    className="group relative flex size-9 cursor-pointer items-center justify-center rounded-full"
                >
                    <span
                        className={cn(
                            'flex items-center justify-center rounded-full border-2 border-white text-white shadow-card transition-transform group-hover:scale-110 motion-reduce:transition-none',
                            selected ? 'size-9' : 'size-7',
                        )}
                        style={{ backgroundColor: color }}
                    >
                        <Icon aria-hidden="true" className="size-4" />
                    </span>
                    {poi.name && zoom >= NAMES_ZOOM ? (
                        <span
                            aria-hidden="true"
                            className="pointer-events-none absolute top-full left-1/2 line-clamp-2 w-24 -translate-x-1/2 text-center text-xs leading-4 font-semibold text-ink [text-shadow:0_0_3px_#fff,0_0_3px_#fff,0_0_3px_#fff]"
                        >
                            {poi.name}
                        </span>
                    ) : null}
                </button>
            </GlMarker>
        );
    });
}
