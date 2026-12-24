import { useEffect, useState } from 'react';

export type MapFetchError = 'rate' | 'invalid' | 'network';

export type MapFetchState<T> = {
    status: 'loading' | 'ready' | 'error';
    data: T | null;
    /** Incremented on every successful load (used to re-frame the map). */
    version: number;
    errorKind: MapFetchError | null;
};

/** GET some JSON; a bad status is thrown as its number (see `mapFetchError`). */
export async function fetchJson<T>(
    url: string,
    signal?: AbortSignal,
): Promise<T> {
    const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        signal,
    });

    if (!response.ok) {
        throw response.status;
    }

    return (await response.json()) as T;
}

export function mapFetchError(error: unknown): MapFetchError {
    return error === 429 ? 'rate' : error === 422 ? 'invalid' : 'network';
}

/**
 * Loads JSON for a URL, debounced, cancelling the previous request when the URL
 * changes. Keeps the previous data (status `loading`) while the next loads, so
 * the UI does not blank out.
 */
export function useMapFetch<T>(
    url: string,
    attempt: number,
    delay = 250,
): MapFetchState<T> {
    const [state, setState] = useState<MapFetchState<T>>({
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
            fetchJson<T>(url, controller.signal)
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
                        errorKind: mapFetchError(error),
                    }));
                });
        }, delay);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [url, attempt]);

    return state;
}
