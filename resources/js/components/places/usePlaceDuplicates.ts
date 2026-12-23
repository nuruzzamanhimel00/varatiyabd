import { useEffect, useState } from 'react';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { toLatinDigits } from '@/lib/format';
import { duplicates as duplicatesRoute } from '@/routes/admin/places';
import type { PlaceDuplicate } from '@/types/places';

type Input = {
    name_bn: string;
    name_en: string;
    latitude: string;
    longitude: string;
    area_id: number | null;
};

/**
 * Looks up possible duplicates while the admin types (debounced), so the
 * warning shows before saving. Starts from the server's list on an edit page.
 */
export function usePlaceDuplicates(
    input: Input,
    initial: PlaceDuplicate[],
    ignoreId: number | null,
): PlaceDuplicate[] {
    const localize = useLocalizedUrl();
    const [found, setFound] = useState<PlaceDuplicate[]>(initial);

    const { name_bn, name_en, latitude, longitude, area_id } = input;

    useEffect(() => {
        const lat = toLatinDigits(latitude.trim());
        const lng = toLatinDigits(longitude.trim());

        if (
            (name_bn.trim() === '' && name_en.trim() === '') ||
            lat === '' ||
            lng === '' ||
            !Number.isFinite(Number(lat)) ||
            !Number.isFinite(Number(lng))
        ) {
            setFound([]);

            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            const query: Record<string, string | number> = {
                name_bn,
                name_en,
                latitude: lat,
                longitude: lng,
            };

            if (area_id !== null) {
                query.area_id = area_id;
            }

            if (ignoreId !== null) {
                query.ignore = ignoreId;
            }

            fetch(localize(duplicatesRoute.url({ query })), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then(async (response) =>
                    response.ok
                        ? ((await response.json()) as {
                              data: PlaceDuplicate[];
                          })
                        : { data: [] },
                )
                .then((body) => setFound(body.data))
                .catch(() => undefined);
        }, 500);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [name_bn, name_en, latitude, longitude, area_id, ignoreId, localize]);

    return found;
}
