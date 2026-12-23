import type { Locale } from '@/types/shared';

type Named = { name_bn: string | null; name_en: string | null };

/** The name in the page language, falling back to the other one. */
export function placeName(place: Named, locale: Locale): string {
    const primary = locale === 'bn' ? place.name_bn : place.name_en;
    const fallback = locale === 'bn' ? place.name_en : place.name_bn;

    return primary || fallback || '';
}

/** The area / thana / district name in the page language. */
export function placeLocation(
    place: { location: { name_bn: string; name_en: string } | null },
    locale: Locale,
): string | null {
    if (!place.location) {
        return null;
    }

    return locale === 'bn' ? place.location.name_bn : place.location.name_en;
}
