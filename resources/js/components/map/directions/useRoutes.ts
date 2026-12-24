import { useEffect, useEffectEvent, useState } from 'react';
import { fetchJson, mapFetchError } from '@/components/discovery/useMapFetch';
import type { MapFetchError } from '@/components/discovery/useMapFetch';
import type { Locale } from '@/types/shared';
import { useLocale } from '@/hooks/useLocale';
import { localizedHref } from '@/lib/locale';
import { route as routeUrl } from '@/routes/map';
import type { LatLng } from '@/types/discovery';
import type { MapRoute, TravelMode } from '@/types/map';
import { BEST_WALK_SECONDS } from './routeMath';

export type ModeChoice = 'best' | TravelMode;

export type ModeResult = {
    status: 'loading' | 'ready' | 'error';
    routes: MapRoute[];
    error: MapFetchError | 'none' | null;
};

export type ModeResults = Record<TravelMode, ModeResult>;

export const TRAVEL_MODES: TravelMode[] = ['car', 'walk', 'bicycle'];

const LOADING: ModeResult = { status: 'loading', routes: [], error: null };

export function pointsParam(points: LatLng[]): string {
    return points
        .map(({ lat, lng }) => `${lat.toFixed(5)},${lng.toFixed(5)}`)
        .join(';');
}

/** The routes for one way of travelling; rejects like `fetchJson`. */
export async function fetchRoutes(
    points: string,
    mode: TravelMode,
    locale: Locale,
    signal?: AbortSignal,
): Promise<MapRoute[]> {
    const url = localizedHref(
        routeUrl.url({ query: { mode, points } }),
        locale,
    );

    return (await fetchJson<{ data: MapRoute[] }>(url, signal)).data;
}

/**
 * Routes for every way of travelling between some points. What the visitor looks at loads
 * first; the rest follows, only to show its time.
 */
export function useRoutes(
    points: string | null,
    choice: ModeChoice,
    attempt: number,
): ModeResults | null {
    const { locale } = useLocale();
    const key = points === null ? null : `${points}#${attempt}`;
    const [loaded, setLoaded] = useState<{
        key: string;
        results: Partial<ModeResults>;
    } | null>(null);

    const firstModes = useEffectEvent((): TravelMode[] =>
        choice === 'best' ? ['walk', 'car'] : [choice],
    );

    useEffect(() => {
        if (points === null || key === null) {
            return;
        }

        const controller = new AbortController();
        const finish = (mode: TravelMode, result: ModeResult) => {
            if (!controller.signal.aborted) {
                setLoaded((previous) => ({
                    key,
                    results: {
                        ...(previous?.key === key ? previous.results : {}),
                        [mode]: result,
                    },
                }));
            }
        };
        const load = async (mode: TravelMode) => {
            try {
                const routes = await fetchRoutes(
                    points,
                    mode,
                    locale,
                    controller.signal,
                );

                finish(
                    mode,
                    routes.length > 0
                        ? { status: 'ready', routes, error: null }
                        : { status: 'error', routes, error: 'none' },
                );
            } catch (error) {
                finish(mode, {
                    status: 'error',
                    routes: [],
                    error: mapFetchError(error),
                });
            }
        };
        const run = async () => {
            const first = firstModes();

            await Promise.all(first.map(load));

            if (!controller.signal.aborted) {
                await Promise.all(
                    TRAVEL_MODES.filter((mode) => !first.includes(mode)).map(
                        load,
                    ),
                );
            }
        };

        void run();

        return () => controller.abort();
    }, [key, points, locale]);

    if (key === null) {
        return null;
    }

    const results = loaded?.key === key ? loaded.results : {};

    return {
        car: results.car ?? LOADING,
        walk: results.walk ?? LOADING,
        bicycle: results.bicycle ?? LOADING,
    };
}

/** "Best": on foot when that is short, otherwise by car. Null while that is not known yet. */
export function bestMode(results: ModeResults): TravelMode | null {
    const { walk, car } = results;

    if (walk.status === 'loading') {
        return null;
    }

    if (
        walk.status === 'ready' &&
        (walk.routes[0].duration <= BEST_WALK_SECONDS || car.status === 'error')
    ) {
        return 'walk';
    }

    return 'car';
}
