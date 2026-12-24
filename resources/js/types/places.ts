import type { PaginatedData } from './engagement';

export type { PaginatedData };

export type PlaceStatus = 'pending' | 'verified' | 'rejected' | 'archived';
export type PlaceSource = 'manual' | 'user_submitted' | 'osm' | 'import';

/** The categories of App\Enums\PlaceCategory (`places.category.<value>` is the label). */
export type PlaceCategoryValue =
    | 'school'
    | 'college'
    | 'university'
    | 'hospital'
    | 'clinic'
    | 'market'
    | 'shopping_mall'
    | 'mosque'
    | 'park'
    | 'bus_stand'
    | 'railway_station'
    | 'metro_station'
    | 'bank'
    | 'restaurant'
    | 'government_office'
    | 'pharmacy'
    | 'temple'
    | 'church'
    | 'mazar'
    | 'cemetery'
    | 'playground'
    | 'atm'
    | 'hotel'
    | 'police_station'
    | 'fuel_station'
    | 'other';

type NamePair = { name_bn: string; name_en: string };

/** A row of the admin list or a member's own list. */
export type PlaceRow = {
    id: number;
    name_bn: string | null;
    name_en: string | null;
    category: PlaceCategoryValue;
    address: string | null;
    latitude: number;
    longitude: number;
    status: PlaceStatus;
    source: PlaceSource;
    is_public: boolean;
    rejection_reason: string | null;
    submitted_by?: string | null;
    verified_by?: string | null;
    verified_at: string | null;
    created_at: string | null;
    updated_at: string | null;
    location: NamePair | null;
    /** Admin queue only: likely duplicates of a pending place. */
    duplicate_count?: number;
};

export type PlaceFormValues = PlaceRow & {
    source_note: string | null;
    submitter_note: string | null;
    division_id: number | null;
    district_id: number | null;
    upazila_id: number | null;
    area_id: number | null;
    is_user_submitted: boolean;
};

export type PlaceDuplicate = {
    id: number;
    name_bn: string | null;
    name_en: string | null;
    category: PlaceCategoryValue;
    status: PlaceStatus;
    distance_m: number;
    reason: 'nearby' | 'same_area';
};

/** A landmark suggestion from the public autocomplete. */
export type PlaceSuggestion = {
    id: number;
    slug: string;
    name_bn: string | null;
    name_en: string | null;
    category: PlaceCategoryValue;
    latitude: number;
    longitude: number;
    location: NamePair | null;
};

export type CoordinateBounds = {
    lat: [number, number];
    lng: [number, number];
};

export type ImportRowState = 'ready' | 'duplicate' | 'invalid';

export type ImportPreview = {
    token: string;
    summary: {
        total: number;
        ready: number;
        duplicate: number;
        invalid: number;
    };
    rows: {
        line: number;
        state: ImportRowState;
        name_bn: string | null;
        name_en: string | null;
        category: string | null;
        latitude: string | null;
        longitude: string | null;
        errors: string[];
        duplicate_of: string | null;
    }[];
};
