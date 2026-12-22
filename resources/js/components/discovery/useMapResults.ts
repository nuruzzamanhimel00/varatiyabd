import { useEffect, useState } from 'react';
import type { MapResponse } from '@/types/discovery';

export type MapResultsState = {
    status: 'loading' | 'ready' | 'error';
    data: MapResponse | null;
    /** Incremented on every successful load (used to re-frame the map). */
    version: number;
    errorKind: 'rate' | 'invalid' | 'network' | null;
};

/**
 * Loads `GET /map-search/data` for a query string, debounced, cancelling the
 * previous request when the query changes. Keeps showing the previous results
 * (status `loading`) while the next ones load, so the UI does not blank out.
 */
export function useMapResults(url: string, attempt: number): MapResultsState {
    const [state, setState] = useState<MapResultsState>({
        status: 'loading',
        data: null,
        version: 0,
        errorKind: null,
    });

    useEffect(() => {
        const controller = new AbortController();

        setState((previous) => ({
            ...previous,
            status: 'loading',
            errorKind: null,
        }));

        const timer = window.setTimeout(() => {
            fetch(url, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then(async (response) => {
                    if (!response.ok) {
                        throw response.status;
                    }

                    return (await response.json()) as MapResponse;
                })
                .then((data) =>
                    setState((previous) => ({
                        status: 'ready',
                        data,
                        version: previous.version + 1,
                        errorKind: null,
                    })),
                )
                .catch((error: unknown) => {
                    if (controller.signal.aborted) {
                        return;
                    }

                    setState((previous) => ({
                        ...previous,
                        status: 'error',
                        errorKind:
                            error === 429
                                ? 'rate'
                                : error === 422
                                  ? 'invalid'
                                  : 'network',
                    }));
                });
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [url, attempt]);

    return state;
}
