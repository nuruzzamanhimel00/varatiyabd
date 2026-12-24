import { describe, expect, it } from 'vitest';
import type { MapRoute } from '@/types/map';
import {
    clearOfEnds,
    furthestApart,
    locateOnRoute,
    measure,
    progressAt,
    splitLine,
} from './routeMath';

/** About 1112 m north, then about 1017 m east. */
const geometry: [number, number][] = [
    [90.4, 23.8],
    [90.4, 23.81],
    [90.41, 23.81],
];
const at = measure(geometry);
const route: MapRoute = {
    distance: 2130,
    duration: 300,
    via: [],
    geometry,
    stops: [2],
    steps: [
        {
            turn: 'depart',
            exit: null,
            name: 'A',
            distance: 1112,
            duration: 200,
            index: 0,
        },
        {
            turn: 'right',
            exit: null,
            name: 'B',
            distance: 1018,
            duration: 100,
            index: 1,
        },
        {
            turn: 'arrive',
            exit: null,
            name: 'B',
            distance: 0,
            duration: 0,
            index: 2,
        },
    ],
};

describe('locateOnRoute', () => {
    it('snaps a position beside the road onto it', () => {
        const spot = locateOnRoute(geometry, at, { lat: 23.805, lng: 90.4002 });

        expect(spot.along).toBeCloseTo(556, -1);
        expect(spot.offset).toBeCloseTo(20, 0);
        expect(spot.bearing).toBeCloseTo(0, 0);
        expect(spot.lng).toBeCloseTo(90.4, 6);
    });

    it('reports how far off the route somebody is', () => {
        const spot = locateOnRoute(geometry, at, { lat: 23.805, lng: 90.402 });

        expect(spot.offset).toBeGreaterThan(190);
    });

    it('keeps to the stretch ahead where the route doubles back', () => {
        const back: [number, number][] = [
            [90.4, 23.8],
            [90.4, 23.82],
            [90.40005, 23.8],
        ];
        const metres = measure(back);
        const position = { lat: 23.805, lng: 90.4 };

        expect(locateOnRoute(back, metres, position, 500).along).toBeLessThan(
            700,
        );
        expect(
            locateOnRoute(back, metres, position, 3800).along,
        ).toBeGreaterThan(3500);
    });
});

describe('progressAt', () => {
    it('counts down to the next turn and to the destination', () => {
        const progress = progressAt(route, at, at[1] / 2);

        expect(progress.next).toBe(1);
        expect(progress.toNext).toBeCloseTo(556, -1);
        expect(progress.duration).toBeCloseTo(200, 0);
        expect(progress.distance).toBeCloseTo(at[2] - at[1] / 2, 3);
    });

    it('has only the arrival left after the last turn, and nothing at the end', () => {
        expect(progressAt(route, at, at[1] + 1).next).toBe(2);
        expect(progressAt(route, at, at[2])).toEqual({
            next: null,
            toNext: 0,
            distance: 0,
            duration: 0,
        });
    });
});

it('splits the line where the traveller is', () => {
    const spot = locateOnRoute(geometry, at, { lat: 23.805, lng: 90.4 });
    const [done, left] = splitLine(geometry, at, spot);

    expect(done).toHaveLength(2);
    expect(left).toHaveLength(3);
    expect(done[1]).toEqual(left[0]);
});

it('keeps the time bubble away from both ends', () => {
    const loop: [number, number][] = [
        [90.4, 23.8],
        [90.41, 23.81],
        [90.42, 23.8],
        [90.4001, 23.8],
    ];

    expect(clearOfEnds(loop)).toEqual({ lat: 23.8, lng: 90.42 });
});

it('finds the place where two routes differ most', () => {
    const other: [number, number][] = [
        [90.4, 23.8],
        [90.41, 23.8],
        [90.41, 23.81],
    ];

    expect(furthestApart(other, geometry)).toEqual({ lat: 23.8, lng: 90.41 });
});
