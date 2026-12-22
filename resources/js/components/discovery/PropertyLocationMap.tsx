import { Marker } from 'react-leaflet';
import { BaseMap } from '@/components/map/BaseMap';
import type { LatLng } from '@/types/discovery';

export type PropertyLocationMapProps = {
    position: LatLng;
    title: string;
    className?: string;
};

/**
 * Details-page map: a single marker at the owner-entered coordinates.
 * Default export so pages can `lazy()` it (Leaflet stays out of list bundles).
 * Scroll-wheel zoom is off so the page can still scroll over the map.
 */
export default function PropertyLocationMap({
    position,
    title,
    className,
}: PropertyLocationMapProps) {
    return (
        <BaseMap
            center={[position.lat, position.lng]}
            zoom={15}
            scrollWheelZoom={false}
            className={className}
        >
            <Marker
                position={[position.lat, position.lng]}
                title={title}
                alt={title}
            />
        </BaseMap>
    );
}
