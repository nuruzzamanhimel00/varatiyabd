import 'leaflet/dist/leaflet.css';
import { usePage } from '@inertiajs/react';
import type { LatLngExpression } from 'leaflet';
import type { ReactNode } from 'react';
import { MapContainer, TileLayer, ZoomControl } from 'react-leaflet';
import './leafletDefaults';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types/shared';

export type BaseMapProps = {
    /** Defaults to the configured map centre (Dhaka). */
    center?: LatLngExpression;
    zoom?: number;
    className?: string;
    scrollWheelZoom?: boolean;
    /** Markers, popups, click handlers, etc. (react-leaflet children). */
    children?: ReactNode;
};

/**
 * Shared Leaflet map: tile URL, attribution, centre and zoom come from the
 * shared `config.map` Inertia prop (env-driven), so production can swap the
 * tile provider without code changes. Give it a height via `className`
 * (Leaflet needs an explicit height). Client-only: Leaflet touches `window`,
 * so do not import this from server-rendered code paths.
 */
export function BaseMap({
    center,
    zoom,
    className,
    scrollWheelZoom = true,
    children,
}: BaseMapProps) {
    const { config } = usePage<SharedProps>().props;
    const t = useT();

    return (
        <MapContainer
            center={center ?? config.map.center}
            zoom={zoom ?? config.map.zoom}
            scrollWheelZoom={scrollWheelZoom}
            zoomControl={false}
            className={cn('z-0 h-80 w-full rounded-lg', className)}
        >
            <TileLayer
                url={config.map.tileUrl}
                attribution={config.map.attribution}
            />
            <ZoomControl
                zoomInTitle={t('map.zoomIn')}
                zoomOutTitle={t('map.zoomOut')}
            />
            {children}
        </MapContainer>
    );
}
