import type { GeoJSONSource } from 'maplibre-gl';
import { useEffect, useEffectEvent } from 'react';
import type { LatLng } from '@/types/discovery';
import { circleRing } from './geometry';
import { useGlMap } from './GlMapContext';

export type GlCircleProps = {
    id: string;
    center: LatLng;
    radiusKm: number;
    color: string;
    fillOpacity: number;
};

/** A circle measured in kilometres (search radius, GPS accuracy). */
export function GlCircle({
    id,
    center,
    radiusKm,
    color,
    fillOpacity,
}: GlCircleProps) {
    const map = useGlMap();
    const { lat, lng } = center;

    const draw = useEffectEvent(() => {
        const data: GeoJSON.Feature = {
            type: 'Feature',
            properties: {},
            geometry: {
                type: 'Polygon',
                coordinates: [circleRing({ lat, lng }, radiusKm)],
            },
        };
        const source = map.getSource<GeoJSONSource>(id);

        if (source) {
            void source.setData(data);

            return;
        }

        map.addSource(id, { type: 'geojson', data });
        map.addLayer({
            id: `${id}-fill`,
            type: 'fill',
            source: id,
            paint: { 'fill-color': color, 'fill-opacity': fillOpacity },
        });
        map.addLayer({
            id: `${id}-line`,
            type: 'line',
            source: id,
            paint: { 'line-color': color, 'line-width': 2 },
        });
    });

    useEffect(() => {
        const onStyle = () => draw();

        map.on('style.load', onStyle);

        return () => {
            map.off('style.load', onStyle);

            // The style is already gone when the whole map is being removed.
            if (map.style && map.getSource(id)) {
                map.removeLayer(`${id}-line`);
                map.removeLayer(`${id}-fill`);
                map.removeSource(id);
            }
        };
    }, [map, id]);

    useEffect(() => {
        if (map.style?._loaded) {
            draw();
        }
    }, [map, lat, lng, radiusKm]);

    return null;
}
