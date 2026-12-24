import { expect, test } from 'vite-plus/test';
import type { MapPoint } from '@/types/map';
import { distanceKm, spreadCoincident } from './geometry';

const point = (id: number, lat: number, lng: number): MapPoint => ({
    id,
    lat,
    lng,
    rent: 10000,
    type: 'flat',
});

test('measures the distance like the server does', () => {
    const km = distanceKm(
        { lat: 23.7806, lng: 90.4167 },
        { lat: 23.8728, lng: 90.3984 },
    );

    expect(km).toBeGreaterThan(10.3);
    expect(km).toBeLessThan(10.5);
});

test('separates listings on one spot by a few metres and leaves others alone', () => {
    const spread = spreadCoincident([
        point(1, 23.78, 90.41),
        point(2, 23.78, 90.41),
        point(3, 23.78, 90.41),
        point(4, 23.79, 90.42),
    ]);

    expect(spread[0]).toEqual(point(1, 23.78, 90.41));
    expect(spread[3]).toEqual(point(4, 23.79, 90.42));

    const metres = distanceKm(spread[0], spread[1]) * 1000;

    expect(metres).toBeGreaterThan(10);
    expect(distanceKm(spread[0], spread[2]) * 1000).toBeLessThan(30);
    expect(distanceKm(spread[1], spread[2]) * 1000).toBeGreaterThan(10);
});
