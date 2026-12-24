import { Marker } from 'maplibre-gl';
import type { PositionAnchor } from 'maplibre-gl';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { createPortal } from 'react-dom';
import { useGlMap } from './GlMapContext';

export type GlMarkerProps = {
    lat: number;
    lng: number;
    anchor?: PositionAnchor;
    /** Stacking among markers. */
    zIndex?: number;
    /** Degrees from north; the content then lies on the map and turns with it. */
    rotation?: number;
    children: ReactNode;
};

/**
 * Markers sit inside the map's click area. Their clicks must stop here, or the map
 * would also treat them as "empty map" clicks: closing the preview just opened.
 */
function createMarkerElement(): HTMLDivElement {
    const element = document.createElement('div');

    element.addEventListener('click', (event) => event.stopPropagation());
    element.addEventListener('dblclick', (event) => event.stopPropagation());

    return element;
}

/** React content pinned to a point on the map (HTML, so Bangla text renders correctly). */
export function GlMarker({
    lat,
    lng,
    anchor = 'center',
    zIndex = 0,
    rotation,
    children,
}: GlMarkerProps) {
    const map = useGlMap();
    const [element] = useState(createMarkerElement);
    const [marker] = useState(() => new Marker({ element, anchor }));

    useEffect(() => {
        marker.setLngLat([lng, lat]).addTo(map);
    }, [map, marker, lat, lng]);

    useEffect(() => {
        if (rotation !== undefined) {
            marker.setRotationAlignment('map').setRotation(rotation);
        }
    }, [marker, rotation]);

    useEffect(() => {
        element.style.zIndex = String(zIndex);
    }, [element, zIndex]);

    useEffect(
        () => () => {
            marker.remove();
        },
        [marker],
    );

    return createPortal(children, element);
}
