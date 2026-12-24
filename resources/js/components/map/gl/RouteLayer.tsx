import type {
    GeoJSONSource,
    LineLayerSpecification,
    Map as MapLibreMap,
    MapMouseEvent,
    PointLike,
} from 'maplibre-gl';
import { useEffect, useEffectEvent } from 'react';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import type { LatLng } from '@/types/discovery';
import type { MapRoute, RoutePoint, TravelMode } from '@/types/map';
import {
    clearOfEnds,
    furthestApart,
    metresBetween,
} from '../directions/routeMath';
import { useRouteText } from '../directions/useRouteText';
import { boundsOf } from './geometry';
import { prefersReducedMotion, useGlMap } from './GlMapContext';
import { GlMarker } from './GlMarker';

const SOURCE = 'vbd-route';
const HIT_LAYER = `${SOURCE}-hit`;
const COLOR = '#15803d';
const COLOR_WALK = '#1d4ed8';
const OTHER = '#7c8a9c';

export type RouteView = {
    /** Start, stops, destination; null where nothing is chosen yet. */
    points: (RoutePoint | null)[];
    routes: MapRoute[];
    chosen: number;
    mode: TravelMode | null;
    onChoose: (index: number) => void;
    /** A turn chosen in the list of steps. */
    focus: LatLng | null;
    /** Room the panels take over the map, in pixels. */
    padding: () => { top: number; right: number; bottom: number; left: number };
};

/** Whether a click landed on one of the routes (then it is not a click on the map). */
export function hitsRoute(map: MapLibreMap, { x, y }: MapMouseEvent['point']) {
    return routeAt(map, { x, y }) !== null;
}

function routeAt(
    map: MapLibreMap,
    { x, y }: { x: number; y: number },
): number | null {
    if (!map.getLayer(HIT_LAYER)) {
        return null;
    }

    const box: [PointLike, PointLike] = [
        [x - 6, y - 6],
        [x + 6, y + 6],
    ];
    const [hit] = map.queryRenderedFeatures(box, { layers: [HIT_LAYER] });

    return hit ? Number(hit.properties.index) : null;
}

type LineData = {
    /** `index` is null for the stretch already travelled. */
    lines: {
        index: number | null;
        chosen: boolean;
        geometry: [number, number][];
    }[];
    /** The bits between the road and the exact points. */
    links: [number, number][][];
    walking: boolean;
};

/** Draws route lines; shared by the directions panel and turn-by-turn navigation. */
export function RouteLines({ lines, links, walking }: LineData) {
    const map = useGlMap();
    const signature = JSON.stringify([
        walking,
        lines.map((line) => [
            line.index,
            line.chosen,
            line.geometry.length,
            line.geometry[0],
            line.geometry[line.geometry.length - 1],
        ]),
        links,
    ]);

    const draw = useEffectEvent(() => {
        const line = (
            coordinates: [number, number][],
            properties: Record<string, unknown>,
        ): GeoJSON.Feature => ({
            type: 'Feature',
            properties,
            geometry: { type: 'LineString', coordinates },
        });
        const data: GeoJSON.FeatureCollection = {
            type: 'FeatureCollection',
            features: [
                ...lines.map(({ index, chosen, geometry }) =>
                    line(geometry, {
                        index: index ?? -1,
                        kind:
                            index === null
                                ? 'done'
                                : !chosen
                                  ? 'other'
                                  : walking
                                    ? 'walk'
                                    : 'ride',
                    }),
                ),
                ...links.map((link) => line(link, { index: -1, kind: 'link' })),
            ],
        };
        const source = map.getSource<GeoJSONSource>(SOURCE);

        if (source) {
            void source.setData(data);

            return;
        }

        map.addSource(SOURCE, { type: 'geojson', data });

        const layer = (
            id: string,
            kinds: string[],
            paint: LineLayerSpecification['paint'],
        ) =>
            map.addLayer({
                id: `${SOURCE}-${id}`,
                type: 'line',
                source: SOURCE,
                filter: ['in', ['get', 'kind'], ['literal', kinds]],
                layout: { 'line-cap': 'round', 'line-join': 'round' },
                paint,
            });

        layer('other-edge', ['other'], {
            'line-color': '#ffffff',
            'line-width': 9,
        });
        layer('other', ['other'], { 'line-color': OTHER, 'line-width': 6 });
        layer('done', ['done'], {
            'line-color': '#94a3b8',
            'line-width': 7,
            'line-opacity': 0.8,
        });
        layer('ride-edge', ['ride'], {
            'line-color': '#ffffff',
            'line-width': 11,
        });
        layer('ride', ['ride'], { 'line-color': COLOR, 'line-width': 7 });
        // Round caps on dashes of no length: a line of dots, as on other maps.
        layer('walk-edge', ['walk'], {
            'line-color': '#ffffff',
            'line-width': 11,
            'line-dasharray': [0, 1.1],
        });
        layer('walk', ['walk'], {
            'line-color': COLOR_WALK,
            'line-width': 7,
            'line-dasharray': [0, 1.7],
        });
        layer('link', ['link'], {
            'line-color': '#475569',
            'line-width': 4,
            'line-dasharray': [0, 2],
        });
        // Wide and invisible: something a finger can hit.
        layer('hit', ['other', 'ride', 'walk'], {
            'line-width': 24,
            'line-opacity': 0,
        });
    });

    useEffect(() => {
        const onStyle = () => draw();

        map.on('style.load', onStyle);

        return () => {
            map.off('style.load', onStyle);

            // The style is already gone when the whole map is being removed.
            if (map.style && map.getSource(SOURCE)) {
                for (const { id } of map.getStyle().layers) {
                    if (id.startsWith(`${SOURCE}-`)) {
                        map.removeLayer(id);
                    }
                }

                map.removeSource(SOURCE);
            }
        };
    }, [map]);

    useEffect(() => {
        if (map.style?._loaded) {
            draw();
        }
    }, [map, signature]);

    return null;
}

/** Dotted links between the exact points and the road, when the road is not next to them. */
export function offRoadLinks(
    points: (LatLng | null)[],
    geometry: [number, number][],
): [number, number][][] {
    const ends: [LatLng | null | undefined, [number, number]][] = [
        [points[0], geometry[0]],
        [points[points.length - 1], geometry[geometry.length - 1]],
    ];

    return ends.flatMap(([point, [lng, lat]]) =>
        point && metresBetween(point, { lat, lng }) > 15
            ? [
                  [
                      [point.lng, point.lat],
                      [lng, lat],
                  ] as [number, number][],
              ]
            : [],
    );
}

/** The start circle, numbered stops and the destination pin. */
export function RoutePins({ points }: { points: (RoutePoint | null)[] }) {
    const t = useT();
    const last = points.length - 1;

    return points.map((point, index) => {
        if (point === null || (index === 0 && point.kind === 'gps')) {
            return null;
        }

        const label =
            point.name ??
            t(
                point.kind === 'gps'
                    ? 'map.dir.yourLocation'
                    : 'map.pickedLocation',
            );

        return (
            <GlMarker
                key={index}
                lat={point.lat}
                lng={point.lng}
                anchor={index === last ? 'bottom' : 'center'}
                zIndex={5}
            >
                {index === last ? (
                    <svg
                        role="img"
                        aria-label={label}
                        viewBox="0 0 32 42"
                        className="h-11 w-8 drop-shadow-md"
                    >
                        <path
                            d="M16 1C7.7 1 1 7.6 1 15.8 1 27 16 41 16 41s15-14 15-25.2C31 7.6 24.3 1 16 1Z"
                            fill="#dc2626"
                            stroke="#fff"
                            strokeWidth="2"
                        />
                        <circle cx="16" cy="16" r="5.5" fill="#fff" />
                    </svg>
                ) : (
                    <span
                        role="img"
                        aria-label={label}
                        className="flex size-6 items-center justify-center rounded-full border-3 border-ink bg-white text-xs font-bold text-ink shadow-card"
                    >
                        {index > 0 ? index : ''}
                    </span>
                )}
            </GlMarker>
        );
    });
}

/** Routes of the directions panel, with a time bubble each; click one to choose it. */
export function RouteLayer({
    points,
    routes,
    chosen,
    mode,
    onChoose,
    focus,
    padding,
}: RouteView) {
    const map = useGlMap();
    const text = useRouteText();
    const route = routes.at(chosen);
    const click = useEffectEvent((event: MapMouseEvent) => {
        const index = routeAt(map, event.point);

        if (index !== null && index >= 0) {
            onChoose(index);
        }
    });

    useEffect(() => {
        const onClick = (event: MapMouseEvent) => click(event);

        map.on('click', onClick);

        return () => {
            map.off('click', onClick);
        };
    }, [map]);

    const frame = useEffectEvent(() => {
        const bounds = boundsOf([
            ...points.filter((point) => point !== null),
            ...routes.flatMap(({ geometry }) =>
                geometry.map(([lng, lat]) => ({ lat, lng })),
            ),
        ]);

        if (bounds) {
            map.fitBounds(
                [
                    [bounds.west, bounds.south],
                    [bounds.east, bounds.north],
                ],
                {
                    padding: padding(),
                    maxZoom: 16,
                    duration: 700,
                    animate: !prefersReducedMotion(),
                },
            );
        }
    });
    const framing = JSON.stringify([
        points.map((point) => point && [point.lat, point.lng]),
        mode,
        routes.length,
    ]);

    useEffect(() => frame(), [framing]);

    useEffect(() => {
        if (focus) {
            map.easeTo({
                center: [focus.lng, focus.lat],
                zoom: Math.max(map.getZoom(), 16.5),
                animate: !prefersReducedMotion(),
            });
        }
    }, [map, focus]);

    return (
        <>
            {route ? (
                <RouteLines
                    walking={mode === 'walk'}
                    links={offRoadLinks(points, route.geometry)}
                    lines={routes
                        .map(({ geometry }, index) => ({
                            index,
                            chosen: index === chosen,
                            geometry,
                        }))
                        .sort((a, b) => Number(a.chosen) - Number(b.chosen))}
                />
            ) : null}
            <RoutePins points={points} />
            {route
                ? routes.map((item, index) => {
                      const { lat, lng } =
                          index === chosen
                              ? clearOfEnds(item.geometry)
                              : furthestApart(item.geometry, route.geometry);

                      return (
                          <GlMarker
                              key={`${mode}-${index}`}
                              lat={lat}
                              lng={lng}
                              anchor="bottom"
                              zIndex={index === chosen ? 4 : 3}
                          >
                              <button
                                  type="button"
                                  aria-pressed={index === chosen}
                                  onClick={() => onChoose(index)}
                                  className={cn(
                                      'mb-2 min-h-11 rounded-control border px-3 py-1 text-center text-sm leading-5 font-bold shadow-card',
                                      index === chosen
                                          ? 'border-white bg-brand-700 text-white'
                                          : 'border-line-strong bg-surface text-ink',
                                  )}
                              >
                                  {text.duration(item.duration)}
                                  <span className="block text-xs font-medium">
                                      {text.distance(item.distance)}
                                  </span>
                              </button>
                          </GlMarker>
                      );
                  })
                : null}
        </>
    );
}
