import L from 'leaflet';
import { useEffect, useState } from 'react';
import { useMap } from 'react-leaflet';
import { BaseMap } from '@/components/map/BaseMap';
import { MapMarkers } from '@/components/map/MapMarkers';
import type { MapPoint } from '@/types/map';

const NO_CARDS: [] = [];

/** Frames the listings once. On touch screens one finger keeps scrolling the page, not the map. */
function PreviewBehaviour({ points }: { points: MapPoint[] }) {
    const map = useMap();

    useEffect(() => {
        if (window.matchMedia('(pointer: coarse)').matches) {
            map.dragging.disable();
            map.getContainer().style.touchAction = 'pan-y pinch-zoom';
        }
    }, [map]);

    useEffect(() => {
        if (points.length > 0) {
            map.fitBounds(
                L.latLngBounds(points.map((point) => [point.lat, point.lng])),
                { padding: [36, 36], maxZoom: 14, animate: false },
            );
        }
    }, [map, points]);

    return null;
}

/** Leaflet part of the home page map; loaded on its own when the section scrolls into view. */
export default function MapPreview({
    points,
    className,
}: {
    points: MapPoint[];
    className?: string;
}) {
    const [highlighted, setHighlighted] = useState<number | null>(null);
    const [selected, setSelected] = useState<number | null>(null);

    return (
        <BaseMap scrollWheelZoom={false} className={className}>
            <PreviewBehaviour points={points} />
            <MapMarkers
                points={points}
                cards={NO_CARDS}
                center={null}
                highlightedId={highlighted}
                selectedId={selected}
                onHighlight={setHighlighted}
                onSelect={setSelected}
            />
        </BaseMap>
    );
}
