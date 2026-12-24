import type { LatLng } from '@/types/discovery';
import type { OwnPlace } from '@/types/map';
import type { Locale } from '@/types/shared';
import { metresBetween } from '../directions/routeMath';
import { groupOfCategory, poiKind } from './poiGroups';
import type { PoiGroupId } from './poiGroups';

/** A hospital, school, shop ... as the map shows it. */
export type Poi = LatLng & {
    key: string;
    /** Null when OpenStreetMap does not know it. */
    name: string | null;
    group: PoiGroupId | null;
    labelKey: string;
    /** Set for our own verified places. */
    placeId: number | null;
    /** Lower is more important. */
    rank: number;
};

const NAME_FIELDS: Record<Locale, string[]> = {
    bn: ['name:bn', 'name', 'name:latin'],
    en: ['name:en', 'name_en', 'name:latin', 'name'],
};

/** An OpenStreetMap place from the map tiles. */
export function poiFromTile(
    properties: Record<string, unknown>,
    [lng, lat]: number[],
    locale: Locale,
): Poi {
    const text = (field: string): string => {
        const value = properties[field];

        return typeof value === 'string' ? value.trim() : '';
    };
    const name = NAME_FIELDS[locale].map(text).find((value) => value !== '');

    return {
        key: `osm:${lat.toFixed(5)}:${lng.toFixed(5)}:${text('subclass')}`,
        name: name ?? null,
        lat,
        lng,
        placeId: null,
        rank: Number(properties.rank ?? 99),
        ...poiKind(text('class'), text('subclass')),
    };
}

export function poiFromPlace(place: OwnPlace): Poi {
    return {
        key: `own:${place.id}`,
        name: place.name,
        lat: place.lat,
        lng: place.lng,
        placeId: place.id,
        rank: 0,
        group: groupOfCategory(place.category),
        labelKey: `places.category.${place.category}`,
    };
}

const SAME_NAME_M = 400;
const SAME_SPOT_M = 30;

/** Ours first, then what OpenStreetMap adds: the same place is not listed twice. */
export function mergePois(own: Poi[], osm: Poi[]): Poi[] {
    const merged = [...own];
    const byKey = new Set(own.map((poi) => poi.key));

    for (const poi of [...osm].sort((a, b) => a.rank - b.rank)) {
        const known =
            byKey.has(poi.key) ||
            merged.some((other) => {
                const metres = metresBetween(other, poi);

                return other.name !== null && other.name === poi.name
                    ? metres < SAME_NAME_M
                    : other.placeId !== null &&
                          other.group === poi.group &&
                          metres < SAME_SPOT_M;
            });

        if (!known) {
            byKey.add(poi.key);
            merged.push(poi);
        }
    }

    return merged;
}

/** The first ones that have room: no two icons closer than `gap` pixels. */
export function withRoom(
    pois: Poi[],
    project: (poi: Poi) => { x: number; y: number },
    gap: number,
    limit: number,
): Poi[] {
    const taken: { x: number; y: number }[] = [];
    const chosen: Poi[] = [];

    for (const poi of pois) {
        const spot = project(poi);

        if (
            taken.every(({ x, y }) => Math.hypot(x - spot.x, y - spot.y) >= gap)
        ) {
            taken.push(spot);
            chosen.push(poi);
        }

        if (chosen.length === limit) {
            break;
        }
    }

    return chosen;
}
