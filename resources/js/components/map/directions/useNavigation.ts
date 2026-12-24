import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { useLocale } from '@/hooks/useLocale';
import type { LatLng } from '@/types/discovery';
import type { MapRoute, RoutePoint, TravelMode } from '@/types/map';
import {
    FIXES_BEFORE_REROUTE,
    REROUTE_EVERY_MS,
    WEAK_SIGNAL_M,
    hasArrived,
    isOffRoute,
} from './guidance';
import { locateOnRoute, measure, metresBetween, progressAt } from './routeMath';
import type { OnRoute, Progress } from './routeMath';
import { fetchRoutes, pointsParam } from './useRoutes';

/** Up to this far from the road, a trip may simply start in a yard or a side path. */
const START_GAP_M = 300;

/** Slower than this, the phone's own heading is noise. */
const HEADING_FROM_MS = 1;

export type Fix = LatLng & {
    accuracy: number;
    /** Metres per second; null when the device does not say. */
    speed: number | null;
};

export type NavigationState = {
    route: MapRoute;
    /** Metres along `route.geometry`, for each of its points. */
    at: number[];
    /** Other ways from here, after `findOthers()`. */
    others: MapRoute[] | null;
    fix: Fix | null;
    /** The position on the route; null before the first fix and while off the route. */
    spot: OnRoute | null;
    progress: Progress;
    /** Degrees from north. */
    heading: number;
    status: 'waiting' | 'moving' | 'off' | 'rerouting' | 'arrived' | 'denied';
    weak: boolean;
    findOthers: () => Promise<void>;
    closeOthers: () => void;
    follow: (route: MapRoute) => void;
};

export type UseNavigationOptions = {
    initial: MapRoute;
    mode: TravelMode;
    /** Stops and destination, in order. */
    targets: RoutePoint[];
};

/**
 * Follows the device along a route. The position is watched only while this is mounted and
 * never stored; it leaves the browser only to ask for a new route.
 */
export function useNavigation({
    initial,
    mode,
    targets,
}: UseNavigationOptions): NavigationState {
    const { locale } = useLocale();
    const [route, setRoute] = useState(initial);
    /** The targets `route.stops` belong to: passed stops drop out on a new route. */
    const [ahead, setAhead] = useState(targets);
    const [others, setOthers] = useState<MapRoute[] | null>(null);
    const [fix, setFix] = useState<Fix | null>(null);
    const [spot, setSpot] = useState<OnRoute | null>(null);
    const [along, setAlong] = useState(0);
    const [heading, setHeading] = useState(() => {
        const [[startLng, startLat]] = initial.geometry;

        return locateOnRoute(initial.geometry, measure(initial.geometry), {
            lat: startLat,
            lng: startLng,
        }).bearing;
    });
    const [status, setStatus] = useState<NavigationState['status']>('waiting');
    const missed = useRef(0);
    /** How far from the road this route began; forgotten once the road is reached. */
    const startGap = useRef<number | null>(null);
    const lastReroute = useRef(0);
    const request = useRef<AbortController | null>(null);
    const at = measure(route.geometry);

    const targetsAhead = () =>
        ahead.filter(
            (_, index) =>
                index === ahead.length - 1 ||
                (at[route.stops[index]] ?? Infinity) > along,
        );

    const follow = (next: MapRoute, position: LatLng) => {
        const metres = measure(next.geometry);
        const start = locateOnRoute(next.geometry, metres, position);

        missed.current = 0;
        startGap.current = start.offset;
        setAhead(targetsAhead());
        setRoute(next);
        setAlong(start.along);
        setSpot(start);
        setHeading(start.bearing);
        setOthers(null);
        setStatus('moving');
    };

    const askFrom = (position: LatLng) => {
        request.current?.abort();

        const controller = new AbortController();

        request.current = controller;

        return fetchRoutes(
            pointsParam([position, ...targetsAhead()]),
            mode,
            locale,
            controller.signal,
        );
    };

    const reroute = async (position: LatLng) => {
        lastReroute.current = Date.now();
        setStatus('rerouting');

        try {
            const [next] = await askFrom(position);

            if (next) {
                follow(next, position);

                return;
            }
        } catch {
            // Tried again after a while, as long as the traveller is off the route.
        }

        setStatus((current) => (current === 'rerouting' ? 'off' : current));
    };

    const onFix = useEffectEvent((position: GeolocationPosition) => {
        if (status === 'arrived') {
            return;
        }

        const { latitude, longitude, accuracy, speed } = position.coords;
        const here: Fix = { lat: latitude, lng: longitude, accuracy, speed };
        const found = locateOnRoute(route.geometry, at, here, along);
        const last = ahead[ahead.length - 1];

        setFix(here);

        startGap.current ??= found.offset <= START_GAP_M ? found.offset : 0;

        if (!isOffRoute(found.offset, accuracy, mode)) {
            startGap.current = 0;
        }

        if (isOffRoute(found.offset - startGap.current, accuracy, mode)) {
            missed.current += 1;
            setSpot(null);

            if (
                position.coords.heading !== null &&
                Number.isFinite(position.coords.heading) &&
                (speed ?? 0) >= HEADING_FROM_MS
            ) {
                setHeading(position.coords.heading);
            }

            if (status === 'rerouting') {
                return;
            }

            setStatus('off');

            if (
                missed.current >= FIXES_BEFORE_REROUTE &&
                accuracy <= WEAK_SIGNAL_M &&
                Date.now() - lastReroute.current >= REROUTE_EVERY_MS
            ) {
                void reroute(here);
            }

            return;
        }

        missed.current = 0;
        setSpot(found);
        setAlong(found.along);
        setHeading(found.bearing);

        const left = at[at.length - 1] - found.along;

        if (
            hasArrived(left, mode) ||
            // The entrance may be nearer than the end of the road.
            (left < 200 && hasArrived(metresBetween(here, last), mode))
        ) {
            request.current?.abort();
            setStatus('arrived');
        } else if (status !== 'rerouting') {
            setStatus('moving');
        }
    });

    const onError = useEffectEvent((error: GeolocationPositionError) => {
        if (error.code === error.PERMISSION_DENIED) {
            setStatus('denied');
        }
        // Anything else is a lost signal: the next fix may come.
    });

    const watching = status !== 'arrived' && status !== 'denied';

    useEffect(() => {
        if (!watching || !('geolocation' in navigator)) {
            return;
        }

        const id = navigator.geolocation.watchPosition(
            (position) => onFix(position),
            (error) => onError(error),
            { enableHighAccuracy: true, maximumAge: 1000, timeout: 30_000 },
        );

        return () => navigator.geolocation.clearWatch(id);
    }, [watching]);

    useEffect(() => () => request.current?.abort(), []);

    return {
        route,
        at,
        others,
        fix,
        spot,
        progress: progressAt(route, at, along),
        heading,
        status,
        weak: fix !== null && fix.accuracy > WEAK_SIGNAL_M,
        findOthers: async () => {
            if (!fix) {
                return;
            }

            try {
                const found = await askFrom(fix);

                // The first one is the way the traveller is already going.
                setOthers(found.slice(1));
            } catch {
                setOthers([]);
            }
        },
        closeOthers: () => setOthers(null),
        follow: (next) => {
            if (fix) {
                follow(next, fix);
            }
        },
    };
}
