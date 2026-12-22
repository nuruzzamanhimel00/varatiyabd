import { useCallback, useEffect, useState } from 'react';

export type ReferenceListStatus = 'idle' | 'loading' | 'ready' | 'error';

export type ReferenceList<T> = {
    options: T[];
    status: ReferenceListStatus;
    /** Fetch again after an error. */
    retry: () => void;
};

const CACHE_TTL_MS = 60_000;
const cache = new Map<string, { at: number; rows: unknown[] }>();

type Settled<T> = { url: string; attempt: number; rows: T[] | null };

/**
 * Load a `{ data: [...] }` list from a public `reference.*` endpoint.
 * Pass `null` to stay idle (parent not chosen yet). Results are kept for a
 * minute so re-opening a cascade does not refetch; stale responses of an
 * earlier URL are ignored.
 */
export function useReferenceList<T>(url: string | null): ReferenceList<T> {
    const [attempt, setAttempt] = useState(0);
    const [settled, setSettled] = useState<Settled<T> | null>(null);

    useEffect(() => {
        if (url === null) {
            return;
        }

        const hit = cache.get(url);

        if (hit && Date.now() - hit.at < CACHE_TTL_MS && attempt === 0) {
            return;
        }

        const controller = new AbortController();

        fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(String(response.status));
                }

                return response.json() as Promise<{ data: T[] }>;
            })
            .then((body) => {
                cache.set(url, { at: Date.now(), rows: body.data });
                setSettled({ url, attempt, rows: body.data });
            })
            .catch((error: unknown) => {
                if (
                    error instanceof DOMException &&
                    error.name === 'AbortError'
                ) {
                    return;
                }

                setSettled({ url, attempt, rows: null });
            });

        return () => controller.abort();
    }, [url, attempt]);

    const retry = useCallback(() => setAttempt((value) => value + 1), []);

    if (url === null) {
        return { options: [], status: 'idle', retry };
    }

    const cached = cache.get(url);

    if (
        cached &&
        Date.now() - cached.at < CACHE_TTL_MS &&
        (settled === null || settled.url !== url || settled.rows !== null)
    ) {
        return { options: cached.rows as T[], status: 'ready', retry };
    }

    if (
        settled === null ||
        settled.url !== url ||
        settled.attempt !== attempt
    ) {
        return { options: [], status: 'loading', retry };
    }

    return settled.rows === null
        ? { options: [], status: 'error', retry }
        : { options: settled.rows, status: 'ready', retry };
}
