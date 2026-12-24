import type { TravelMode } from '@/types/map';

/** Metres before a turn at which it is announced, far first. */
const ANNOUNCE_AT: Record<TravelMode, [number, number]> = {
    car: [400, 60],
    bicycle: [150, 30],
    walk: [60, 15],
};

/** Farther than this from the route (or than the GPS error) counts as off it. */
const OFF_ROUTE_M: Record<TravelMode, number> = {
    car: 50,
    bicycle: 40,
    walk: 30,
};

const ARRIVED_M: Record<TravelMode, number> = {
    car: 30,
    bicycle: 20,
    walk: 15,
};

/** Worse than this, the position says too little to act on. */
export const WEAK_SIGNAL_M = 100;

/** One bad fix is not a wrong turn. */
export const FIXES_BEFORE_REROUTE = 3;
export const REROUTE_EVERY_MS = 15_000;

export function isOffRoute(
    offset: number,
    accuracy: number,
    mode: TravelMode,
): boolean {
    return offset > Math.max(OFF_ROUTE_M[mode], Math.min(accuracy, 100));
}

export function hasArrived(metresLeft: number, mode: TravelMode): boolean {
    return metresLeft <= ARRIVED_M[mode];
}

/**
 * Which announcement of a turn is due: 'far', 'near' or none. When both are, only the near one.
 */
export function announcement(
    metres: number,
    mode: TravelMode,
): 'far' | 'near' | null {
    const [far, near] = ANNOUNCE_AT[mode];

    return metres <= near ? 'near' : metres <= far ? 'far' : null;
}
