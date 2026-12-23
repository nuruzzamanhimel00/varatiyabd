import L from 'leaflet';
import { useEffect, useRef } from 'react';
import {
    Circle,
    CircleMarker,
    Tooltip,
    useMap,
    useMapEvents,
} from 'react-leaflet';
import { BaseMap } from '@/components/map/BaseMap';
import type { LatLng, MapProperty } from '@/types/discovery';
import { MapMarkers } from './MapMarkers';

export type MapBounds = {
    south: number;
    west: number;
    north: number;
    east: number;
};

export type MapFit = 'circle' | 'markers' | 'none';

export type PropertiesMapProps = {
    properties: MapProperty[];
    highlightedId: number | null;
    selectedId: number | null;
    onHighlight: (id: number | null) => void;
    onSelect: (id: number) => void;
    /** Search centre (GPS or a picked point) and its radius ring. */
    center: LatLng | null;
    /** A chosen landmark ("near <place>"): drawn as a small marker on the centre. */
    landmark?: (LatLng & { name: string }) | null;
    radiusKm: number | null;
    /** How to frame the map when `fitKey` changes. */
    fit: MapFit;
    fitKey: string | number;
    /** The map is shown again (tab switch): recompute its size. */
    visible: boolean;
    /** A click on empty map: use this point as the search centre. */
    onPickCenter: (position: LatLng) => void;
    /** The visitor panned or zoomed. */
    onMoved: (bounds: MapBounds) => void;
    className?: string;
};

const IGNORE_PROGRAMMATIC_MS = 900;

function prefersReducedMotion(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

type ControllerProps = Pick<
    PropertiesMapProps,
    | 'properties'
    | 'center'
    | 'radiusKm'
    | 'fit'
    | 'fitKey'
    | 'visible'
    | 'onPickCenter'
    | 'onMoved'
>;

/** Framing, resize handling and user events (a child of the map). */
function MapController({
    properties,
    center,
    radiusKm,
    fit,
    fitKey,
    visible,
    onPickCenter,
    onMoved,
}: ControllerProps) {
    const map = useMap();
    const ignoreUntil = useRef(0);
    const latest = useRef({ properties, center, radiusKm });
    const lastPopupClose = useRef(0);

    useEffect(() => {
        latest.current = { properties, center, radiusKm };
    });

    useMapEvents({
        popupclose: () => {
            lastPopupClose.current = Date.now();
        },
        click: (event) => {
            // A click that only dismissed a popup must not start a new search.
            if (Date.now() - lastPopupClose.current < 300) {
                return;
            }

            onPickCenter({ lat: event.latlng.lat, lng: event.latlng.lng });
        },
        dragend: () => reportMove(),
        zoomend: () => reportMove(),
    });

    function reportMove() {
        if (Date.now() < ignoreUntil.current) {
            return;
        }

        const bounds = map.getBounds();

        onMoved({
            south: bounds.getSouth(),
            west: bounds.getWest(),
            north: bounds.getNorth(),
            east: bounds.getEast(),
        });
    }

    const lastFramed = useRef<string | null>(null);

    useEffect(() => {
        map.invalidateSize();

        // A hidden map has no size to frame against; frame once it shows.
        const size = map.getSize();

        if (size.x === 0 || size.y === 0) {
            return;
        }

        const framing = `${fit}:${fitKey}`;

        if (fit === 'none' || lastFramed.current === framing) {
            return;
        }

        lastFramed.current = framing;

        const {
            properties: items,
            center: point,
            radiusKm: radius,
        } = latest.current;
        const animate = !prefersReducedMotion();

        ignoreUntil.current = Date.now() + IGNORE_PROGRAMMATIC_MS;

        if (fit === 'circle' && point && radius) {
            map.fitBounds(
                L.latLng(point.lat, point.lng).toBounds(radius * 2000),
                {
                    animate,
                    padding: [16, 16],
                },
            );
        } else if (items.length > 0) {
            map.fitBounds(
                L.latLngBounds(
                    items.map((item) => [item.latitude, item.longitude]),
                ),
                { animate, padding: [40, 40], maxZoom: 15 },
            );
        } else if (point) {
            map.setView([point.lat, point.lng], 13, { animate });
        }
    }, [map, fit, fitKey, visible]);

    useEffect(() => {
        const container = map.getContainer();
        const observer = new ResizeObserver(() => map.invalidateSize());

        observer.observe(container);

        return () => observer.disconnect();
    }, [map]);

    return null;
}

/**
 * The map-search map: listing markers, the search circle, framing and
 * pan/zoom reporting, on top of the shared `BaseMap` (env tile server).
 * Default export so the page can `lazy()` it and keep Leaflet out of other bundles.
 */
export default function PropertiesMap({
    properties,
    highlightedId,
    selectedId,
    onHighlight,
    onSelect,
    center,
    landmark,
    radiusKm,
    fit,
    fitKey,
    visible,
    onPickCenter,
    onMoved,
    className,
}: PropertiesMapProps) {
    return (
        <BaseMap className={className}>
            <MapController
                properties={properties}
                center={center}
                radiusKm={radiusKm}
                fit={fit}
                fitKey={fitKey}
                visible={visible}
                onPickCenter={onPickCenter}
                onMoved={onMoved}
            />
            {center && radiusKm ? (
                <Circle
                    center={[center.lat, center.lng]}
                    radius={radiusKm * 1000}
                    interactive={false}
                    pathOptions={{
                        color: '#15803d',
                        weight: 2,
                        fillColor: '#16a34a',
                        fillOpacity: 0.08,
                    }}
                />
            ) : null}
            {landmark ? (
                <CircleMarker
                    center={[landmark.lat, landmark.lng]}
                    radius={9}
                    interactive={false}
                    pathOptions={{
                        color: '#ffffff',
                        weight: 3,
                        fillColor: '#166534',
                        fillOpacity: 1,
                    }}
                >
                    <Tooltip permanent direction="top" offset={[0, -8]}>
                        {landmark.name}
                    </Tooltip>
                </CircleMarker>
            ) : null}
            <MapMarkers
                properties={properties}
                highlightedId={highlightedId}
                selectedId={selectedId}
                onHighlight={onHighlight}
                onSelect={onSelect}
            />
        </BaseMap>
    );
}
