import type { LatLng } from '@/types/discovery';
import type { MapPoint } from '@/types/map';
import type { MapBounds } from '../PropertiesMap';

const EARTH_RADIUS_KM = 6371;
const rad = (degrees: number) => (degrees * Math.PI) / 180;
const deg = (radians: number) => (radians * 180) / Math.PI;

/** A circle on the ground as a closed ring of [lng, lat] pairs (GeoJSON order). */
export function circleRing(
    center: LatLng,
    radiusKm: number,
    points = 72,
): [number, number][] {
    const lat = rad(center.lat);
    const lng = rad(center.lng);
    const distance = radiusKm / EARTH_RADIUS_KM;
    const ring: [number, number][] = [];

    for (let index = 0; index < points; index += 1) {
        const bearing = (2 * Math.PI * index) / points;
        const pointLat = Math.asin(
            Math.sin(lat) * Math.cos(distance) +
                Math.cos(lat) * Math.sin(distance) * Math.cos(bearing),
        );
        const pointLng =
            lng +
            Math.atan2(
                Math.sin(bearing) * Math.sin(distance) * Math.cos(lat),
                Math.cos(distance) - Math.sin(lat) * Math.sin(pointLat),
            );

        ring.push([deg(pointLng), deg(pointLat)]);
    }

    ring.push(ring[0]);

    return ring;
}

/** Smallest box around some points, or null when there are none. */
export function boundsOf(points: readonly LatLng[]): MapBounds | null {
    if (points.length === 0) {
        return null;
    }

    const latitudes = points.map((point) => point.lat);
    const longitudes = points.map((point) => point.lng);

    return {
        south: Math.min(...latitudes),
        west: Math.min(...longitudes),
        north: Math.max(...latitudes),
        east: Math.max(...longitudes),
    };
}

/** Straight-line distance, like the server's (App\Services\Search\GeoDistance). */
export function distanceKm(from: LatLng, to: LatLng): number {
    const half =
        Math.sin(rad(to.lat - from.lat) / 2) ** 2 +
        Math.cos(rad(from.lat)) *
            Math.cos(rad(to.lat)) *
            Math.sin(rad(to.lng - from.lng) / 2) ** 2;

    return 2 * EARTH_RADIUS_KM * Math.asin(Math.min(1, Math.sqrt(half)));
}

const SPREAD_KM = 0.015;

/**
 * Listings on exactly the same spot (flats in one building) would hide each other at
 * every zoom: the second and later ones move about 15 metres away, in a spiral.
 */
export function spreadCoincident(points: MapPoint[]): MapPoint[] {
    const seen = new Map<string, number>();

    return points.map((point) => {
        const spot = `${point.lat.toFixed(5)}:${point.lng.toFixed(5)}`;
        const position = seen.get(spot) ?? 0;

        seen.set(spot, position + 1);

        if (position === 0) {
            return point;
        }

        const angle = position * 2.4;
        const distance = deg(
            (SPREAD_KM * Math.sqrt(position)) / EARTH_RADIUS_KM,
        );

        return {
            ...point,
            lat: point.lat + distance * Math.cos(angle),
            lng:
                point.lng +
                (distance * Math.sin(angle)) / Math.cos(rad(point.lat)),
        };
    });
}
