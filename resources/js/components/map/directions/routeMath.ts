import type { LatLng } from '@/types/discovery';
import type { MapRoute, RouteStep } from '@/types/map';

const METRES_PER_DEGREE = 111_195;
const rad = (degrees: number) => (degrees * Math.PI) / 180;

/** Metres east and north of an origin; accurate enough for the few hundred metres around it. */
function offsetFrom(
    origin: LatLng,
    [lng, lat]: [number, number],
): [number, number] {
    return [
        (lng - origin.lng) * METRES_PER_DEGREE * Math.cos(rad(origin.lat)),
        (lat - origin.lat) * METRES_PER_DEGREE,
    ];
}

export function metresBetween(from: LatLng, to: LatLng): number {
    return Math.hypot(...offsetFrom(from, [to.lng, to.lat]));
}

/** Metres along the route at each point of its line. */
export function measure(geometry: [number, number][]): number[] {
    const at = [0];

    for (let index = 1; index < geometry.length; index += 1) {
        const [lng, lat] = geometry[index - 1];

        at.push(
            at[index - 1] +
                Math.hypot(...offsetFrom({ lat, lng }, geometry[index])),
        );
    }

    return at;
}

export type OnRoute = LatLng & {
    /** Metres travelled from the start. */
    along: number;
    /** Metres between the position and the route. */
    offset: number;
    /** Direction of the route here, in degrees from north. */
    bearing: number;
};

/** How much further away the expected stretch may be than the nearest one. */
const PREFER_EXPECTED_M = 20;
const LOOK_BACK_M = 80;
const LOOK_AHEAD_M = 600;

/**
 * The spot on the route closest to a position. Where a route passes the same place twice,
 * the stretch just ahead of `from` (the previous `along`) wins.
 */
export function locateOnRoute(
    geometry: [number, number][],
    at: number[],
    position: LatLng,
    from: number | null = null,
): OnRoute {
    let nearest: OnRoute | null = null;
    let expected: OnRoute | null = null;

    for (let index = 1; index < geometry.length; index += 1) {
        const [startX, startY] = offsetFrom(position, geometry[index - 1]);
        const [endX, endY] = offsetFrom(position, geometry[index]);
        const deltaX = endX - startX;
        const deltaY = endY - startY;
        const squared = deltaX ** 2 + deltaY ** 2;
        const part =
            squared === 0
                ? 0
                : Math.min(
                      1,
                      Math.max(
                          0,
                          -(startX * deltaX + startY * deltaY) / squared,
                      ),
                  );
        const offset = Math.hypot(
            startX + part * deltaX,
            startY + part * deltaY,
        );
        const along = at[index - 1] + part * (at[index] - at[index - 1]);
        const isExpected =
            from !== null &&
            along >= from - LOOK_BACK_M &&
            along <= from + LOOK_AHEAD_M;

        if (
            nearest !== null &&
            offset >= nearest.offset &&
            (!isExpected || (expected !== null && offset >= expected.offset))
        ) {
            continue;
        }

        const [startLng, startLat] = geometry[index - 1];
        const [endLng, endLat] = geometry[index];
        const spot: OnRoute = {
            lat: startLat + part * (endLat - startLat),
            lng: startLng + part * (endLng - startLng),
            along,
            offset,
            bearing: ((Math.atan2(deltaX, deltaY) * 180) / Math.PI + 360) % 360,
        };

        if (nearest === null || offset < nearest.offset) {
            nearest = spot;
        }

        if (isExpected && (expected === null || offset < expected.offset)) {
            expected = spot;
        }
    }

    if (nearest === null) {
        const [lng, lat] = geometry[0];

        return {
            lat,
            lng,
            along: 0,
            offset: metresBetween(position, { lat, lng }),
            bearing: 0,
        };
    }

    return expected && expected.offset <= nearest.offset + PREFER_EXPECTED_M
        ? expected
        : nearest;
}

export type Progress = {
    /** Position in `route.steps` of the next thing to do; null after the last one. */
    next: number | null;
    /** Metres to it. */
    toNext: number;
    /** Metres and seconds left to the destination. */
    distance: number;
    duration: number;
};

/** Leaving a stop is not something to announce: the traveller just goes on. */
function isAction(step: RouteStep): boolean {
    return step.turn !== 'depart';
}

export function progressAt(
    route: MapRoute,
    at: number[],
    along: number,
): Progress {
    const total = at[at.length - 1];
    const startOf = (index: number) => at[route.steps[index].index] ?? total;
    let duration = 0;
    let next: number | null = null;

    route.steps.forEach((step, index) => {
        const start = startOf(index);
        const end = index + 1 < route.steps.length ? startOf(index + 1) : total;

        if (start > along) {
            duration += step.duration;

            if (next === null && isAction(step)) {
                next = index;
            }
        } else if (end > along) {
            duration += step.duration * ((end - along) / (end - start));
        }
    });

    return {
        next,
        toNext: next === null ? 0 : startOf(next) - along,
        distance: Math.max(0, total - along),
        duration,
    };
}

/**
 * Where the time bubble of the chosen route sits: the point furthest from both ends, so it
 * covers neither pin, even when the route loops back past one of them.
 */
export function clearOfEnds(geometry: [number, number][]): LatLng {
    const point = (index: number): LatLng => ({
        lat: geometry[index][1],
        lng: geometry[index][0],
    });
    const start = point(0);
    const end = point(geometry.length - 1);
    const every = Math.max(1, Math.floor(geometry.length / 60));
    let best = { spot: start, metres: -1 };

    for (let index = 0; index < geometry.length; index += every) {
        const spot = point(index);
        const metres = Math.min(
            metresBetween(start, spot),
            metresBetween(end, spot),
        );

        if (metres > best.metres) {
            best = { spot, metres };
        }
    }

    return best.spot;
}

/** Where another route is furthest from the chosen one, so their bubbles do not overlap. */
export function furthestApart(
    geometry: [number, number][],
    chosen: [number, number][],
): LatLng {
    const at = measure(chosen);
    const every = Math.max(1, Math.floor(geometry.length / 40));
    let best = { ...clearOfEnds(geometry), offset: -1 };

    for (let index = 0; index < geometry.length; index += every) {
        const [lng, lat] = geometry[index];
        const { offset } = locateOnRoute(chosen, at, { lat, lng });

        if (offset > best.offset) {
            best = { lat, lng, offset };
        }
    }

    return { lat: best.lat, lng: best.lng };
}

/** "Best": on foot when that takes a quarter of an hour at most, otherwise by car. */
export const BEST_WALK_SECONDS = 15 * 60;

/** Cut the line at a distance: the travelled part and the part still to go. */
export function splitLine(
    geometry: [number, number][],
    at: number[],
    spot: OnRoute,
): [[number, number][], [number, number][]] {
    const cut = at.findIndex((metres) => metres > spot.along);
    const here: [number, number] = [spot.lng, spot.lat];

    return cut === -1
        ? [geometry, [here, geometry[geometry.length - 1]]]
        : [
              [...geometry.slice(0, cut), here],
              [here, ...geometry.slice(cut)],
          ];
}
