import { useEffect, useState } from 'react';
import { useLocale } from '@/hooks/useLocale';
import { localizedHref } from '@/lib/locale';
import { card as cardRoute } from '@/routes/map-search';
import type { MapProperty } from '@/types/discovery';
import { fetchJson } from './useMapFetch';

const KEEP_MS = 5 * 60 * 1000;

const cache = new Map<
    string,
    { at: number; request: Promise<MapProperty | null> }
>();

/** One listing's card, or null when it is no longer public. Remembered for five minutes. */
function loadCard(url: string): Promise<MapProperty | null> {
    const known = cache.get(url);

    if (known && Date.now() - known.at < KEEP_MS) {
        return known.request;
    }

    const request = fetchJson<{ data: MapProperty }>(url)
        .then((body) => body.data)
        .catch((error: unknown) => {
            if (error === 404) {
                return null;
            }

            cache.delete(url);

            throw error;
        });

    cache.set(url, { at: Date.now(), request });

    return request;
}

export type PropertyCardState =
    | { status: 'idle' | 'loading' | 'gone' | 'error'; card: null }
    | { status: 'ready'; card: MapProperty };

/** The card behind a map marker: from the loaded list when it is there, else fetched. */
export function usePropertyCard(
    id: number | null,
    known: MapProperty[],
): PropertyCardState {
    const { locale } = useLocale();
    const listed = known.find((property) => property.id === id) ?? null;
    const url =
        id === null || listed ? null : localizedHref(cardRoute.url(id), locale);
    const [loaded, setLoaded] = useState<{
        url: string;
        state: PropertyCardState;
    } | null>(null);

    useEffect(() => {
        if (url === null) {
            return;
        }

        let current = true;
        const finish = (state: PropertyCardState) => {
            if (current) {
                setLoaded({ url, state });
            }
        };

        loadCard(url)
            .then((card) =>
                finish(
                    card
                        ? { status: 'ready', card }
                        : { status: 'gone', card: null },
                ),
            )
            .catch(() => finish({ status: 'error', card: null }));

        return () => {
            current = false;
        };
    }, [url]);

    if (id === null) {
        return { status: 'idle', card: null };
    }

    if (listed) {
        return { status: 'ready', card: listed };
    }

    return loaded !== null && loaded.url === url
        ? loaded.state
        : { status: 'loading', card: null };
}
