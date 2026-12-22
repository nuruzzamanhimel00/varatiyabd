import { useCallback, useEffect, useState } from 'react';

/** A row of the `/reference/*` JSON contract (names in both languages). */
export type ReferenceRow = {
    id: number;
    slug: string;
    name_bn: string;
    name_en: string;
};

export type ReferenceKind = 'district' | 'upazila' | 'area';

/** Child lists of the location tree: where to fetch them and the parent parameter. */
const ENDPOINTS: Record<ReferenceKind, { path: string; parent: string }> = {
    district: { path: '/reference/districts', parent: 'division_id' },
    upazila: { path: '/reference/upazilas', parent: 'district_id' },
    area: { path: '/reference/areas', parent: 'upazila_id' },
};

const cache = new Map<string, Promise<ReferenceRow[]>>();

function load(kind: ReferenceKind, parentId: number): Promise<ReferenceRow[]> {
    const { path, parent } = ENDPOINTS[kind];
    const url = `${path}?${parent}=${parentId}`;
    const cached = cache.get(url);

    if (cached) {
        return cached;
    }

    const request = fetch(url, { headers: { Accept: 'application/json' } })
        .then(async (response) => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const body = (await response.json()) as
                | ReferenceRow[]
                | { data: ReferenceRow[] };

            return Array.isArray(body) ? body : body.data;
        })
        .catch((error: unknown) => {
            cache.delete(url);

            throw error;
        });

    cache.set(url, request);

    return request;
}

export type ReferenceState = {
    rows: ReferenceRow[];
    status: 'idle' | 'loading' | 'ready' | 'error';
    retry: () => void;
};

/**
 * Child locations of a parent (districts of a division, ...), fetched once per
 * parent from the shared JSON contract. `parentId = null` means "no parent
 * chosen yet" and yields an idle, empty list. Swap this hook to change the source.
 */
export function useReferenceRows(
    kind: ReferenceKind,
    parentId: number | null,
): ReferenceState {
    const [attempt, setAttempt] = useState(0);
    const [state, setState] = useState<{
        key: string;
        rows: ReferenceRow[];
        status: ReferenceState['status'];
    }>({ key: '', rows: [], status: 'idle' });

    const key = parentId === null ? '' : `${kind}:${parentId}:${attempt}`;

    useEffect(() => {
        if (parentId === null) {
            return;
        }

        let cancelled = false;

        load(kind, parentId)
            .then((rows) => {
                if (!cancelled) {
                    setState({ key, rows, status: 'ready' });
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setState({ key, rows: [], status: 'error' });
                }
            });

        return () => {
            cancelled = true;
        };
    }, [kind, parentId, key]);

    const retry = useCallback(() => setAttempt((value) => value + 1), []);

    if (parentId === null) {
        return { rows: [], status: 'idle', retry };
    }

    if (state.key !== key) {
        return { rows: [], status: 'loading', retry };
    }

    return { rows: state.rows, status: state.status, retry };
}
