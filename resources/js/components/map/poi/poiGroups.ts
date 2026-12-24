import {
    Bus,
    Church,
    Cross,
    Fuel,
    GraduationCap,
    Hotel,
    Landmark,
    MapPin,
    MoonStar,
    Pill,
    ShoppingBasket,
    TreePine,
    Trees,
    Utensils,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { PlaceCategoryValue } from '@/types/places';

export type PoiGroupId =
    | 'hospital'
    | 'pharmacy'
    | 'school'
    | 'mosque'
    | 'worship'
    | 'market'
    | 'restaurant'
    | 'bank'
    | 'transport'
    | 'park'
    | 'hotel'
    | 'government'
    | 'fuel'
    | 'cemetery';

type PoiGroup = {
    icon: LucideIcon;
    /** Behind a white icon: at least 4.5:1. */
    color: string;
    /** The kinds of our own places that belong here. */
    categories: PlaceCategoryValue[];
};

/** Kinds of place a visitor can ask for, in menu order. */
export const POI_GROUPS: Record<PoiGroupId, PoiGroup> = {
    hospital: {
        icon: Cross,
        color: '#b91c1c',
        categories: ['hospital', 'clinic'],
    },
    school: {
        icon: GraduationCap,
        color: '#1d4ed8',
        categories: ['school', 'college', 'university'],
    },
    mosque: {
        icon: MoonStar,
        color: '#0f766e',
        categories: ['mosque', 'mazar'],
    },
    market: {
        icon: ShoppingBasket,
        color: '#a21caf',
        categories: ['market', 'shopping_mall'],
    },
    transport: {
        icon: Bus,
        color: '#4338ca',
        categories: ['bus_stand', 'railway_station', 'metro_station'],
    },
    bank: { icon: Landmark, color: '#475569', categories: ['bank', 'atm'] },
    restaurant: {
        icon: Utensils,
        color: '#c2410c',
        categories: ['restaurant'],
    },
    pharmacy: { icon: Pill, color: '#be185d', categories: ['pharmacy'] },
    park: {
        icon: Trees,
        color: '#15803d',
        categories: ['park', 'playground'],
    },
    worship: {
        icon: Church,
        color: '#7e22ce',
        categories: ['temple', 'church'],
    },
    hotel: { icon: Hotel, color: '#9d174d', categories: ['hotel'] },
    government: {
        icon: Landmark,
        color: '#334155',
        categories: ['government_office', 'police_station'],
    },
    fuel: { icon: Fuel, color: '#92400e', categories: ['fuel_station'] },
    cemetery: { icon: TreePine, color: '#3f6212', categories: ['cemetery'] },
};

export const POI_GROUP_IDS = Object.keys(POI_GROUPS) as PoiGroupId[];

/** What a place is: its group (if we have one) and the translation key of its kind. */
export type PoiKind = { group: PoiGroupId | null; labelKey: string };

const kind = (group: PoiGroupId, category: PlaceCategoryValue): PoiKind => ({
    group,
    labelKey: `places.category.${category}`,
});

const BY_SUBCLASS: Record<string, PoiKind> = {
    hospital: kind('hospital', 'hospital'),
    clinic: kind('hospital', 'clinic'),
    doctors: kind('hospital', 'clinic'),
    dentist: kind('hospital', 'clinic'),
    pharmacy: kind('pharmacy', 'pharmacy'),
    chemist: kind('pharmacy', 'pharmacy'),
    school: kind('school', 'school'),
    kindergarten: kind('school', 'school'),
    college: kind('school', 'college'),
    university: kind('school', 'university'),
    muslim: kind('mosque', 'mosque'),
    hindu: kind('worship', 'temple'),
    buddhist: kind('worship', 'temple'),
    christian: kind('worship', 'church'),
    marketplace: kind('market', 'market'),
    supermarket: kind('market', 'market'),
    greengrocer: kind('market', 'market'),
    department_store: kind('market', 'shopping_mall'),
    mall: kind('market', 'shopping_mall'),
    restaurant: kind('restaurant', 'restaurant'),
    fast_food: kind('restaurant', 'restaurant'),
    food_court: kind('restaurant', 'restaurant'),
    cafe: kind('restaurant', 'restaurant'),
    bank: kind('bank', 'bank'),
    atm: kind('bank', 'atm'),
    bus_stop: kind('transport', 'bus_stand'),
    bus_station: kind('transport', 'bus_stand'),
    station: kind('transport', 'railway_station'),
    halt: kind('transport', 'railway_station'),
    subway: kind('transport', 'metro_station'),
    park: kind('park', 'park'),
    garden: kind('park', 'park'),
    playground: kind('park', 'playground'),
    hotel: kind('hotel', 'hotel'),
    guest_house: kind('hotel', 'hotel'),
    government: kind('government', 'government_office'),
    public_building: kind('government', 'government_office'),
    courthouse: kind('government', 'government_office'),
    townhall: kind('government', 'government_office'),
    post_office: kind('government', 'government_office'),
    fire_station: kind('government', 'government_office'),
    police: kind('government', 'police_station'),
    fuel: kind('fuel', 'fuel_station'),
    cemetery: kind('cemetery', 'cemetery'),
    grave_yard: kind('cemetery', 'cemetery'),
};

/** Sports grounds are tagged with the sport, so they are recognised by class. */
const BY_CLASS: Record<string, PoiKind> = {
    pitch: kind('park', 'playground'),
    stadium: kind('park', 'playground'),
    lodging: { group: null, labelKey: 'places.category.hotel' },
    shop: { group: null, labelKey: 'map.poi.shop' },
    grocery: { group: null, labelKey: 'map.poi.shop' },
    clothing_store: { group: null, labelKey: 'map.poi.shop' },
    office: { group: null, labelKey: 'map.poi.office' },
};

/** Sort an OpenStreetMap place (OpenMapTiles `class` and `subclass`) into our kinds. */
export function poiKind(className: string, subclass: string): PoiKind {
    // A pitch's subclass is its sport; anything else is known by its subclass first.
    return (
        (className === 'pitch' ? undefined : BY_SUBCLASS[subclass]) ??
        BY_CLASS[className] ?? { group: null, labelKey: 'map.poi.other' }
    );
}

const ALWAYS = { icon: MapPin, color: '#475569' };

export function poiLook(group: PoiGroupId | null): {
    icon: LucideIcon;
    color: string;
} {
    return group === null ? ALWAYS : POI_GROUPS[group];
}

/** The group one of our own places belongs to. */
export function groupOfCategory(
    category: PlaceCategoryValue,
): PoiGroupId | null {
    return (
        POI_GROUP_IDS.find((id) =>
            POI_GROUPS[id].categories.includes(category),
        ) ?? null
    );
}
