import { useState } from 'react';
import type { MapProperty } from '@/types/discovery';
import type { MapListResponse } from '@/types/map';
import type { MapFetchState } from './useMapFetch';
import { fetchJson, useMapFetch } from './useMapFetch';

type Later = {
    /** The first page these belong to; a new search makes them stale. */
    version: number;
    items: MapProperty[];
    page: number;
    status: 'idle' | 'loading' | 'error';
};

export type MapListState = Omit<MapFetchState<MapListResponse>, 'data'> & {
    /** Every card loaded so far, or null before the first answer. */
    items: MapProperty[] | null;
    total: number;
    hasMore: boolean;
    moreStatus: Later['status'];
    loadMore: () => void;
};

/** The list beside the map: page one follows the search, `loadMore` appends the next. */
export function useMapList(
    url: string,
    attempt: number,
    delay?: number,
): MapListState {
    const { data, ...first } = useMapFetch<MapListResponse>(
        `${url}&page=1`,
        attempt,
        delay,
    );
    const [stored, setStored] = useState<Later | null>(null);
    const version = first.version;
    const later: Later =
        stored?.version === version
            ? stored
            : { version, items: [], page: 1, status: 'idle' };
    const hasMore = data !== null && later.page < data.meta.last_page;

    const loadMore = () => {
        if (!hasMore || later.status === 'loading') {
            return;
        }

        const page = later.page + 1;
        // Only touch the state while it still belongs to this search.
        const settle = (next: Later) =>
            setStored((current) =>
                current?.version === version ? next : current,
            );

        setStored({ ...later, status: 'loading' });
        fetchJson<MapListResponse>(`${url}&page=${page}`)
            .then((response) =>
                settle({
                    version,
                    items: [...later.items, ...response.data],
                    page,
                    status: 'idle',
                }),
            )
            .catch(() => settle({ ...later, status: 'error' }));
    };

    // A listing published between two pages can push a card onto the next one.
    const items =
        data === null
            ? null
            : [
                  ...new Map(
                      [...data.data, ...later.items].map((item) => [
                          item.id,
                          item,
                      ]),
                  ).values(),
              ];

    return {
        ...first,
        items,
        total: data?.meta.total ?? 0,
        hasMore,
        moreStatus: later.status,
        loadMore,
    };
}
