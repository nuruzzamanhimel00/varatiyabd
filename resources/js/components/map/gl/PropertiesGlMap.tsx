import type { MapLibreEvent, MapMouseEvent } from 'maplibre-gl';
import { usePage } from '@inertiajs/react';
import { ZoomIn } from 'lucide-react';
import {
    Suspense,
    lazy,
    useEffect,
    useEffectEvent,
    useRef,
    useState,
} from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { Alert, Skeleton } from '@/components/ui';
import type {
    GeolocationStatus,
    LocatedPosition,
} from '@/components/discovery/useGeolocation';
import { isGeolocationFailure } from '@/components/discovery/useGeolocation';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import { create as suggestCreate } from '@/routes/places/mine';
import { useLocale } from '@/hooks/useLocale';
import type { LatLng, MapProperty } from '@/types/discovery';
import type {
    MapPageConfig,
    MapRoute,
    MapStyleId,
    RoutePoint,
    TravelMode,
} from '@/types/map';
import type { SharedProps } from '@/types/shared';
import { PoiCard } from '../poi/PoiCard';
import { PoiChips } from '../poi/PoiChips';
import type { PoiGroupId } from '../poi/poiGroups';
import type { Poi } from '../poi/pois';
import type { PropertiesMapProps } from '../PropertiesMap';
import { boundsOf, circleRing } from './geometry';
import { GlCircle } from './GlCircle';
import { GlMap } from './GlMap';
import { prefersReducedMotion, useGlMap } from './GlMapContext';
import { GlMarker } from './GlMarker';
import { GlPopup } from './GlPopup';
import { ListingMarkers } from './ListingMarkers';
import { MapControls } from './MapControls';
import { initialStyle, rememberStyle } from './mapStyles';
import { NavigationView } from './NavigationView';
import { PoiLayer, poiAt } from './PoiLayer';
import type { PoiStatus } from './PoiLayer';
import { RouteLayer, hitsRoute } from './RouteLayer';
import type { RouteView } from './RouteLayer';
import { StyleSwitcher } from './StyleSwitcher';

const LeafletPropertiesMap = lazy(() => import('../PropertiesMap'));

export type PropertiesGlMapProps = PropertiesMapProps & {
    map: MapPageConfig;
    /** Last GPS position, drawn as the "you are here" dot. */
    userPosition: LocatedPosition | null;
    onLocate?: () => void;
    geoStatus: GeolocationStatus;
    /** Drawn over the top of the map, also in full screen. */
    overlay?: ReactNode;
    /** Directions on the map; null while their panel is closed. */
    route: Omit<RouteView, 'padding'> | null;
    /** Turn-by-turn guidance, from "Start" until "End". */
    navigation: {
        route: MapRoute;
        mode: TravelMode;
        points: RoutePoint[];
        onEnd: () => void;
    } | null;
    /** Way to a listing or place; absent while directions are switched off. */
    onDirections?: (target: RoutePoint) => void;
    /** Look for listings around a place. */
    onSearchNear: (place: LatLng & { id: number | null; name: string }) => void;
    /** The next click on the map sets a point of the route: places are not opened. */
    picking: boolean;
    /** This browser cannot draw the map, so guidance cannot run either. */
    onUnsupported: () => void;
};

/**
 * The map-search map (MapLibre): listing markers, search circle, visitor position,
 * controls and map styles. Browsers without WebGL2 get the Leaflet map instead.
 * Default export so the page can `lazy()` it and keep MapLibre out of other bundles.
 */
export default function PropertiesGlMap(props: PropertiesGlMapProps) {
    const { config } = usePage<SharedProps>().props;
    const t = useT();
    const [supported, setSupported] = useState(true);
    const [styleId, setStyleId] = useState<MapStyleId>(() =>
        initialStyle(props.map),
    );
    const [styleFailed, setStyleFailed] = useState(false);
    const [resetCount, setResetCount] = useState(0);
    const [poiGroup, setPoiGroup] = useState<PoiGroupId | null>(null);
    const [poiStatus, setPoiStatus] = useState<PoiStatus>('loading');
    const [poi, setPoi] = useState<Poi | null>(null);
    const [zoomToPlaces, setZoomToPlaces] = useState(0);
    const root = useRef<HTMLDivElement>(null);

    if (!supported) {
        return (
            <Suspense
                fallback={<Skeleton className="size-full rounded-none" />}
            >
                <div
                    className={cn(
                        // Leaflet's zoom buttons make room for the overlay.
                        'relative [&_.leaflet-top]:top-14!',
                        props.className,
                    )}
                >
                    <LeafletPropertiesMap {...props} className="h-full" />
                    <div className="pointer-events-none absolute top-3 right-3 left-3 z-1000">
                        {props.overlay}
                    </div>
                </div>
            </Suspense>
        );
    }

    const { center, radiusKm, landmark, userPosition, route, navigation } =
        props;
    const { onDirections, onSearchNear } = props;
    const { poi: places } = props.map;
    // On a phone the directions panel lies over the map and needs its corners.
    const besidePanel = route ? 'max-lg:hidden' : undefined;
    const poiName = (place: Poi) => place.name ?? t(place.labelKey);
    const directionsTo = onDirections
        ? (property: MapProperty) => {
              props.onSelect(null);
              onDirections({
                  name: property.title,
                  lat: property.latitude,
                  lng: property.longitude,
                  kind: 'place',
                  propertyId: property.id,
              });
          }
        : undefined;

    return (
        <div ref={root} className={cn('relative bg-surface', props.className)}>
            <GlMap
                config={props.map}
                raster={config.map}
                center={config.map.center}
                zoom={config.map.zoom}
                styleId={styleId}
                label={t('discovery.map.mapLabel')}
                onUnsupported={() => {
                    setSupported(false);
                    props.onUnsupported();
                }}
                onStyleFailed={() => setStyleFailed(true)}
            >
                <MapCamera
                    {...props}
                    resetCount={resetCount}
                    poiOpen={poi !== null}
                    onPoi={places ? setPoi : undefined}
                    zoomToPlaces={zoomToPlaces}
                />
                {center && radiusKm ? (
                    <GlCircle
                        id="vbd-radius"
                        center={center}
                        radiusKm={radiusKm}
                        color="#16a34a"
                        fillOpacity={0.08}
                    />
                ) : null}
                {userPosition && !navigation ? (
                    <UserPosition position={userPosition} />
                ) : null}
                {landmark ? (
                    <GlMarker lat={landmark.lat} lng={landmark.lng} zIndex={5}>
                        <span className="pointer-events-none relative block size-5 rounded-full border-3 border-white bg-brand-800 shadow-card">
                            <span className="absolute bottom-full left-1/2 mb-1.5 w-max max-w-48 -translate-x-1/2 rounded-control bg-surface px-2 py-1 text-sm font-semibold text-ink shadow-card">
                                {landmark.name}
                            </span>
                        </span>
                    </GlMarker>
                ) : null}
                <ListingMarkers
                    points={props.points}
                    cards={props.cards}
                    clustering={props.map.clustering}
                    center={center}
                    highlightedId={props.highlightedId}
                    selectedId={props.selectedId}
                    onHighlight={props.onHighlight}
                    onSelect={props.onSelect}
                    onDirections={directionsTo}
                />
                {places && poiGroup && !navigation ? (
                    <PoiLayer
                        key={poiGroup}
                        group={poiGroup}
                        tiles={places.tiles}
                        selectedKey={poi?.key ?? null}
                        onSelect={setPoi}
                        onStatus={setPoiStatus}
                    />
                ) : null}
                {poi && !navigation ? (
                    <GlPopup
                        key={poi.key}
                        lat={poi.lat}
                        lng={poi.lng}
                        markerHeight={20}
                        above={false}
                        onClose={() => setPoi(null)}
                    >
                        <PoiCard
                            poi={poi}
                            onDirections={
                                onDirections
                                    ? () => {
                                          setPoi(null);
                                          onDirections({
                                              name: poiName(poi),
                                              lat: poi.lat,
                                              lng: poi.lng,
                                              kind: 'place',
                                              propertyId: null,
                                          });
                                      }
                                    : undefined
                            }
                            onListingsNear={() => {
                                setPoi(null);
                                onSearchNear({
                                    id: poi.placeId,
                                    name: poiName(poi),
                                    lat: poi.lat,
                                    lng: poi.lng,
                                });
                            }}
                        />
                    </GlPopup>
                ) : null}
                {navigation ? (
                    <NavigationView {...navigation} />
                ) : route ? (
                    <RouteLayer {...route} padding={routePadding} />
                ) : null}
                {navigation ? null : (
                    <MapControls
                        className={besidePanel}
                        onLocate={props.onLocate}
                        locating={props.geoStatus === 'locating'}
                        onReset={() => setResetCount((count) => count + 1)}
                        fullscreenTarget={() => root.current}
                    />
                )}
            </GlMap>
            {navigation ? null : (
                <div
                    className={cn(
                        'pointer-events-none absolute top-3 right-18 left-3 z-10 flex flex-col gap-2',
                        besidePanel,
                    )}
                >
                    {places ? (
                        <PoiChips
                            value={poiGroup}
                            onChange={(group) => {
                                setPoi(null);
                                setPoiStatus('loading');
                                setPoiGroup(group);
                            }}
                        />
                    ) : null}
                    {poiGroup ? (
                        <PoiNote
                            status={poiStatus}
                            onZoom={() => setZoomToPlaces((count) => count + 1)}
                        />
                    ) : null}
                    {props.overlay}
                </div>
            )}
            {navigation ? null : (
                <StyleSwitcher
                    className={besidePanel}
                    styles={props.map.styles}
                    value={styleId}
                    onChange={(id) => {
                        setStyleFailed(false);
                        setStyleId(id);
                        rememberStyle(id);
                    }}
                />
            )}
            {!route &&
            (styleFailed || isGeolocationFailure(props.geoStatus)) ? (
                <div className="absolute inset-x-3 bottom-24 z-10 mx-auto max-w-md space-y-2">
                    {styleFailed ? (
                        <Alert
                            tone="warning"
                            onDismiss={() => setStyleFailed(false)}
                        >
                            {t('map.styleFailed')}
                        </Alert>
                    ) : null}
                    {isGeolocationFailure(props.geoStatus) ? (
                        <Alert tone="warning">
                            {t(`discovery.geo.${props.geoStatus}`)}
                        </Alert>
                    ) : null}
                </div>
            ) : null}
        </div>
    );
}

/** Keep routes clear of the panels: beside the map on a computer, over it on a phone. */
function routePadding() {
    if (window.matchMedia('(min-width: 64rem)').matches) {
        return { top: 80, bottom: 60, left: 80, right: 90 };
    }

    const height = (id: string) =>
        document.getElementById(id)?.offsetHeight ?? 0;

    return {
        top: height('directions-form') + 32,
        bottom: height('directions-sheet') + 24,
        left: 32,
        right: 32,
    };
}

/** Why no places are on the map yet, and what to do when one is missing. */
function PoiNote({
    status,
    onZoom,
}: {
    status: PoiStatus;
    onZoom: () => void;
}) {
    const t = useT();
    const box =
        'pointer-events-auto w-fit max-w-full rounded-control bg-surface px-3 py-1.5 text-sm font-medium text-ink shadow-card';

    if (status === 'zoom') {
        return (
            <button
                type="button"
                onClick={onZoom}
                className={cn(
                    box,
                    'inline-flex min-h-11 items-center gap-2 text-left font-semibold text-brand-700 hover:bg-surface-sunken',
                )}
            >
                <ZoomIn aria-hidden="true" className="size-5 shrink-0" />
                {t('map.poi.zoomIn')}
            </button>
        );
    }

    return status === 'loading' ? null : (
        <p role="status" className={box}>
            {status === 'none' ? `${t('map.poi.none')} ` : null}
            <AppLink
                href={suggestCreate.url()}
                className="font-semibold text-brand-700 underline underline-offset-4"
            >
                {t('map.poi.missing')}
            </AppLink>
        </p>
    );
}

function UserPosition({ position }: { position: LocatedPosition }) {
    const t = useT();

    return (
        <>
            <GlCircle
                id="vbd-accuracy"
                center={position}
                radiusKm={Math.max(position.accuracy, 1) / 1000}
                color="#2563eb"
                fillOpacity={0.12}
            />
            <GlMarker lat={position.lat} lng={position.lng} zIndex={6}>
                <span
                    role="img"
                    aria-label={t('map.youAreHere')}
                    title={t('map.youAreHere')}
                    className="block size-5 rounded-full border-3 border-white bg-blue-600 shadow-card"
                />
            </GlMarker>
        </>
    );
}

type CameraProps = PropertiesGlMapProps & {
    resetCount: number;
    poiOpen: boolean;
    onPoi?: (poi: Poi) => void;
    /** Counts the presses on "zoom in to see these places". */
    zoomToPlaces: number;
};

/** Framing and visitor events: what `MapController` does for Leaflet. */
function MapCamera({
    points,
    center,
    placeCenter,
    radiusKm,
    fit,
    fitKey,
    visible,
    selectedId,
    onPickCenter,
    onMoved,
    resetCount,
    poiOpen,
    onPoi,
    zoomToPlaces,
    picking,
    navigation,
}: CameraProps) {
    const map = useGlMap();
    const { locale } = useLocale();

    const pick = useEffectEvent((event: MapMouseEvent) => {
        // A click that only closes the preview must not start a new search.
        if (
            selectedId !== null ||
            navigation !== null ||
            (!picking && hitsRoute(map, event.point))
        ) {
            return;
        }

        const place =
            onPoi && !picking ? poiAt(map, event.point, locale) : null;

        if (place) {
            onPoi?.(place);

            return;
        }

        if (poiOpen) {
            return;
        }

        onPickCenter({ lat: event.lngLat.lat, lng: event.lngLat.lng });
    });

    const reportMove = useEffectEvent(() => {
        const bounds = map.getBounds();

        onMoved({
            south: Math.max(bounds.getSouth(), -90),
            west: Math.max(bounds.getWest(), -180),
            north: Math.min(bounds.getNorth(), 90),
            east: Math.min(bounds.getEast(), 180),
        });
    });

    useEffect(() => {
        let moved = false;

        const onStart = (event: MapLibreEvent) => {
            const byVisitor =
                Boolean(event.originalEvent) ||
                (event as { byVisitor?: boolean }).byVisitor === true;

            moved = moved || byVisitor;
        };
        const onEnd = () => {
            if (moved) {
                moved = false;
                reportMove();
            }
        };
        const onClick = (event: MapMouseEvent) => pick(event);

        map.on('click', onClick);
        map.on('dragstart', onStart);
        map.on('zoomstart', onStart);
        map.on('moveend', onEnd);

        return () => {
            map.off('click', onClick);
            map.off('dragstart', onStart);
            map.off('zoomstart', onStart);
            map.off('moveend', onEnd);
        };
    }, [map]);

    const frame = useEffectEvent((straighten: boolean) => {
        const target =
            fit === 'circle' && center && radiusKm
                ? boundsOf(
                      circleRing(center, radiusKm).map(([lng, lat]) => ({
                          lat,
                          lng,
                      })),
                  )
                : boundsOf(points);
        const middle = center ?? placeCenter;
        const animate = !prefersReducedMotion();
        const camera = straighten ? { bearing: 0 } : {};

        if (target) {
            map.fitBounds(
                [
                    [target.west, target.south],
                    [target.east, target.north],
                ],
                {
                    ...camera,
                    animate,
                    duration: 700,
                    padding: fit === 'circle' ? 16 : 56,
                    maxZoom: 15,
                },
            );
        } else if (middle) {
            map.easeTo({
                ...camera,
                center: [middle.lng, middle.lat],
                zoom: 13,
                animate,
            });
        }
    });

    const lastFramed = useRef<string | null>(null);

    useEffect(() => {
        map.resize();

        const container = map.getContainer();
        const framing = `${fit}:${fitKey}`;

        // A hidden map has no size to frame against; frame once it shows.
        if (
            fit === 'none' ||
            container.clientWidth === 0 ||
            lastFramed.current === framing
        ) {
            return;
        }

        lastFramed.current = framing;
        frame(false);
    }, [map, fit, fitKey, visible]);

    useEffect(() => {
        if (resetCount > 0) {
            frame(true);
        }
    }, [resetCount]);

    useEffect(() => {
        if (zoomToPlaces > 0) {
            map.easeTo(
                { zoom: 14.6, animate: !prefersReducedMotion() },
                { byVisitor: true },
            );
        }
    }, [map, zoomToPlaces]);

    return null;
}
