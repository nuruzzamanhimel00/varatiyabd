import type { GeoJSONSource, MapSourceDataEvent } from 'maplibre-gl';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import type { LatLng, MapProperty } from '@/types/discovery';
import type { MapPoint } from '@/types/map';
import { PropertyPreview } from '../PropertyPreview';
import type { Cluster } from './ClusterMarker';
import { ClusterMarker } from './ClusterMarker';
import { distanceKm, spreadCoincident } from './geometry';
import { prefersReducedMotion, useGlMap } from './GlMapContext';
import { GlPopup } from './GlPopup';
import { RENT_MARKER_HEIGHT, RentMarker } from './RentMarker';

const SOURCE = 'vbd-listings';
/** Beyond this many rent markers in view, the rest stay plain dots (clustering off). */
const MAX_RENT_MARKERS = 300;
/** Groups break up above this zoom; `spreadCoincident` keeps one building's flats apart there. */
const CLUSTER_MAX_ZOOM = 17;
const SEPARATE_ZOOM = 16;
const OPEN_DELAY_MS = 200;
const CLOSE_DELAY_MS = 250;

type InView = { key: string; clusters: Cluster[]; ids: number[] };

const NOTHING: InView = { key: '', clusters: [], ids: [] };

export type ListingMarkersProps = {
    points: MapPoint[];
    cards: MapProperty[];
    clustering: boolean;
    center: LatLng | null;
    highlightedId: number | null;
    selectedId: number | null;
    onHighlight: (id: number | null) => void;
    onSelect: (id: number | null) => void;
    onDirections?: (property: MapProperty) => void;
};

/**
 * Listings as groups and rent markers. MapLibre does the grouping (a GeoJSON source);
 * what it finds in view is drawn as HTML, so counts and rents are in Bangla and every
 * marker is a real button. Hovering or focusing previews a listing, choosing pins it.
 */
export function ListingMarkers({
    points: listings,
    cards,
    clustering,
    center,
    highlightedId,
    selectedId,
    onHighlight,
    onSelect,
    onDirections,
}: ListingMarkersProps) {
    const map = useGlMap();
    const points = spreadCoincident(listings);
    const byId = new Map(points.map((point) => [point.id, point]));
    const [inView, setInView] = useState<InView>(NOTHING);
    const [hoveredId, setHoveredId] = useState<number | null>(null);
    const timer = useRef(0);

    const draw = useEffectEvent(() => {
        const data: GeoJSON.FeatureCollection = {
            type: 'FeatureCollection',
            features: points.map((point) => ({
                type: 'Feature',
                properties: { id: point.id },
                geometry: {
                    type: 'Point',
                    coordinates: [point.lng, point.lat],
                },
            })),
        };
        const source = map.getSource<GeoJSONSource>(SOURCE);

        if (source) {
            void source.setData(data);

            return;
        }

        map.addSource(SOURCE, {
            type: 'geojson',
            data,
            cluster: clustering,
            clusterRadius: 70,
            clusterMaxZoom: CLUSTER_MAX_ZOOM,
        });
        // The exact spot of each listing. Without a layer MapLibre would not load the source.
        map.addLayer({
            id: `${SOURCE}-dots`,
            type: 'circle',
            source: SOURCE,
            filter: ['!', ['has', 'point_count']],
            paint: {
                'circle-radius': 4,
                'circle-color': '#15803d',
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 2,
            },
        });
    });

    const look = useEffectEvent(() => {
        if (!map.getSource(SOURCE) || !map.isSourceLoaded(SOURCE)) {
            return;
        }

        const bounds = map.getBounds();
        const clusters = new Map<number, Cluster>();
        const ids = new Set<number>();

        // A feature near a tile border is reported once per tile.
        for (const feature of map.querySourceFeatures(SOURCE)) {
            if (feature.geometry.type !== 'Point') {
                continue;
            }

            const [lng, lat] = feature.geometry.coordinates;
            const {
                cluster_id: cluster,
                point_count: count,
                id,
            } = feature.properties;

            if (!bounds.contains([lng, lat])) {
                continue;
            }

            if (typeof cluster === 'number') {
                clusters.set(cluster, {
                    id: cluster,
                    lat,
                    lng,
                    count: Number(count),
                });
            } else {
                ids.add(Number(id));
            }
        }

        // In list order (nearest first), so the cap keeps the most relevant ones.
        const visible = points
            .filter((point) => ids.has(point.id))
            .slice(0, MAX_RENT_MARKERS)
            .map((point) => point.id);
        const key = [
            ...[...clusters.values()].map(
                (cluster) =>
                    `${cluster.id}/${cluster.count}/${cluster.lat}/${cluster.lng}`,
            ),
            ...visible,
        ].join();

        setInView((current) =>
            current.key === key
                ? current
                : { key, clusters: [...clusters.values()], ids: visible },
        );
    });

    useEffect(() => {
        const onStyle = () => draw();
        const onLook = () => look();
        const onData = (event: MapSourceDataEvent) => {
            if (event.sourceId === SOURCE) {
                look();
            }
        };

        map.on('style.load', onStyle);
        map.on('sourcedata', onData);
        map.on('moveend', onLook);
        map.on('idle', onLook);

        return () => {
            map.off('style.load', onStyle);
            map.off('sourcedata', onData);
            map.off('moveend', onLook);
            map.off('idle', onLook);

            // The style is already gone when the whole map is being removed.
            if (map.style && map.getSource(SOURCE)) {
                map.removeLayer(`${SOURCE}-dots`);
                map.removeSource(SOURCE);
            }
        };
    }, [map]);

    useEffect(() => {
        if (map.style?._loaded) {
            draw();
        }
    }, [map, listings]);

    useEffect(() => () => window.clearTimeout(timer.current), []);

    const selected = selectedId === null ? null : byId.get(selectedId);
    const hovered = hoveredId === null ? null : byId.get(hoveredId);
    const previewed = selected ?? hovered ?? null;

    const reveal = useEffectEvent((point: MapPoint) => {
        const { clientHeight } = map.getContainer();
        const grouped = !inView.ids.includes(point.id);

        // Keep the point in the lower half so its preview fits above it.
        map.easeTo({
            center: [point.lng, point.lat],
            zoom: grouped
                ? Math.max(map.getZoom(), SEPARATE_ZOOM)
                : map.getZoom(),
            offset: [0, Math.min(170, Math.max(0, clientHeight / 2 - 40))],
            animate: !prefersReducedMotion(),
            duration: 500,
        });
    });

    const shownId = selected?.id ?? null;

    useEffect(() => {
        if (selected) {
            reveal(selected);
        }
    }, [shownId]);

    const previewLater = (id: number | null) => {
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(
            () => setHoveredId(id),
            id === null ? CLOSE_DELAY_MS : OPEN_DELAY_MS,
        );
    };

    const onPreview = (point: MapPoint, entered: boolean) => {
        onHighlight(entered ? point.id : null);
        previewLater(entered ? point.id : null);
    };

    const choose = (id: number) => {
        window.clearTimeout(timer.current);
        setHoveredId(null);
        onSelect(id);
    };

    const openCluster = (cluster: Cluster) => {
        map.getSource<GeoJSONSource>(SOURCE)
            ?.getClusterExpansionZoom(cluster.id)
            .then((zoom) =>
                map.easeTo({
                    center: [cluster.lng, cluster.lat],
                    zoom,
                    animate: !prefersReducedMotion(),
                }),
            )
            // The group vanished because new results arrived in the meantime.
            .catch(() => undefined);
    };

    // A chosen or highlighted listing shows even while it sits inside a group.
    const shown = [
        ...new Set([...inView.ids, highlightedId, selectedId, hoveredId]),
    ].flatMap((id) => {
        const point = id === null ? undefined : byId.get(id);

        return point ? [point] : [];
    });

    return (
        <>
            {inView.clusters.map((cluster) => (
                <ClusterMarker
                    key={`cluster-${cluster.id}`}
                    cluster={cluster}
                    onOpen={openCluster}
                />
            ))}
            {shown.map((point) => (
                <RentMarker
                    key={point.id}
                    point={point}
                    active={
                        point.id === highlightedId ||
                        point.id === selectedId ||
                        point.id === hoveredId
                    }
                    onPreview={onPreview}
                    onSelect={choose}
                />
            ))}
            {previewed ? (
                <GlPopup
                    key={`${previewed.id}-${previewed === selected}`}
                    lat={previewed.lat}
                    lng={previewed.lng}
                    markerHeight={RENT_MARKER_HEIGHT}
                    above={previewed === selected}
                    onClose={() => {
                        setHoveredId(null);

                        if (previewed === selected) {
                            onSelect(null);
                        }
                    }}
                >
                    <div
                        onPointerEnter={() =>
                            window.clearTimeout(timer.current)
                        }
                        onPointerLeave={() => previewLater(null)}
                    >
                        <PropertyPreview
                            id={previewed.id}
                            known={cards}
                            distanceKm={
                                center ? distanceKm(center, previewed) : null
                            }
                            onDirections={onDirections}
                        />
                    </div>
                </GlPopup>
            ) : null}
        </>
    );
}
