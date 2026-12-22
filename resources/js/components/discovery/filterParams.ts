import {
    formatDecimal,
    formatNumber,
    formatTaka,
    toLatinDigits,
} from '@/lib/format';
import type {
    SearchFilters,
    SelectedFilters,
    SortKey,
} from '@/types/discovery';
import type { Locale } from '@/types/shared';
import type { TranslateFn } from '@/hooks/useT';

/** Editable form state (text inputs hold strings; empty string = not set). */
export type FilterDraft = {
    q: string;
    category: string;
    subcategory: string;
    division: number | null;
    district: number | null;
    upazila: number | null;
    area: number | null;
    min_rent: string;
    max_rent: string;
    bedrooms: string;
    bathrooms: string;
    furnishing: string;
    tenant_type: string;
    min_size: string;
    max_size: string;
    available_from: string;
    parking: boolean;
    lift: boolean;
    verified: boolean;
    lat: number | null;
    lng: number | null;
    radius: number | null;
};

export type QueryParams = Record<string, string | number>;

const text = (value: string | number | null): string =>
    value === null ? '' : String(value);

/** Form state from the server's echo of the current filters. */
export function draftFromFilters(
    filters: SearchFilters,
    selected: SelectedFilters,
): FilterDraft {
    return {
        q: text(filters.q),
        category: text(filters.category),
        subcategory: text(filters.subcategory),
        division: selected.division?.id ?? filters.division,
        district: selected.district?.id ?? filters.district,
        upazila: selected.upazila?.id ?? filters.upazila,
        area: selected.area?.id ?? filters.area,
        min_rent: text(filters.min_rent),
        max_rent: text(filters.max_rent),
        bedrooms: text(filters.bedrooms),
        bathrooms: text(filters.bathrooms),
        furnishing: text(filters.furnishing),
        tenant_type: text(filters.tenant_type),
        min_size: text(filters.min_size),
        max_size: text(filters.max_size),
        available_from: text(filters.available_from),
        parking: filters.parking,
        lift: filters.lift,
        verified: filters.verified,
        lat: filters.lat,
        lng: filters.lng,
        radius: filters.radius,
    };
}

/** Query string parameters for a draft: empty values and `false` flags are omitted. */
export function draftToParams(draft: FilterDraft, sort?: SortKey): QueryParams {
    const params: QueryParams = {};
    const put = (key: string, value: string | number | null) => {
        if (value !== null && value !== '') {
            params[key] = value;
        }
    };

    put('q', draft.q.trim());
    put('category', draft.category);
    put('subcategory', draft.category ? draft.subcategory : '');
    put('division', draft.division);
    put('district', draft.district);
    put('upazila', draft.upazila);
    put('area', draft.area);
    put('min_rent', toLatinDigits(draft.min_rent));
    put('max_rent', toLatinDigits(draft.max_rent));
    put('bedrooms', draft.bedrooms);
    put('bathrooms', draft.bathrooms);
    put('furnishing', draft.furnishing);
    put('tenant_type', draft.tenant_type);
    put('min_size', toLatinDigits(draft.min_size));
    put('max_size', toLatinDigits(draft.max_size));
    put('available_from', draft.available_from);

    if (draft.parking) {
        params.parking = 1;
    }

    if (draft.lift) {
        params.lift = 1;
    }

    if (draft.verified) {
        params.verified = 1;
    }

    if (draft.lat !== null && draft.lng !== null) {
        params.lat = Number(draft.lat.toFixed(6));
        params.lng = Number(draft.lng.toFixed(6));
        put('radius', draft.radius);
    }

    if (sort && sort !== 'newest' && (sort !== 'nearest' || 'lat' in params)) {
        params.sort = sort;
    }

    return params;
}

/** Parameters for the filters the server currently applies (used by chips and sort). */
export function paramsFromFilters(
    filters: SearchFilters,
    selected: SelectedFilters,
    sort: SortKey = filters.sort,
): QueryParams {
    return draftToParams(draftFromFilters(filters, selected), sort);
}

/** Digits only (Bangla digits converted); for rent and size inputs. */
export function sanitizeNumber(value: string): string {
    return toLatinDigits(value).replace(/\D/g, '');
}

export type FilterChip = {
    /** Stable key; also the draft fields removed with this chip. */
    key: string;
    label: string;
    /** Query parameters this chip contributes (removed when it is dismissed). */
    remove: string[];
};

/** Removable chips describing the active filters (locked ones are skipped). */
export function buildChips(
    filters: SearchFilters,
    selected: SelectedFilters,
    t: TranslateFn,
    locale: Locale,
    locked: string[],
): FilterChip[] {
    const chips: FilterChip[] = [];
    const add = (key: string, label: string, remove: string[]) =>
        chips.push({ key, label, remove });

    if (filters.q) {
        add('q', t('discovery.chip.q', { value: filters.q }), ['q']);
    }

    if (selected.category && !locked.includes('category')) {
        add('category', selected.category.name, ['category', 'subcategory']);
    }

    if (selected.subcategory && !locked.includes('category')) {
        add('subcategory', selected.subcategory.name, ['subcategory']);
    }

    const place =
        selected.area ??
        selected.upazila ??
        selected.district ??
        selected.division;

    if (place && locked.length === 0) {
        const level = selected.area
            ? ['area']
            : selected.upazila
              ? ['upazila', 'area']
              : selected.district
                ? ['district', 'upazila', 'area']
                : ['division', 'district', 'upazila', 'area'];

        add('location', place.name, level);
    }

    if (filters.min_rent !== null || filters.max_rent !== null) {
        const min =
            filters.min_rent !== null
                ? formatTaka(filters.min_rent, locale)
                : null;
        const max =
            filters.max_rent !== null
                ? formatTaka(filters.max_rent, locale)
                : null;

        add(
            'rent',
            min && max
                ? t('discovery.chip.rentRange', { min, max })
                : min
                  ? t('discovery.chip.rentFrom', { min })
                  : t('discovery.chip.rentTo', { max: max ?? '' }),
            ['min_rent', 'max_rent'],
        );
    }

    if (filters.bedrooms !== null) {
        add(
            'bedrooms',
            t(
                filters.bedrooms >= 5
                    ? 'discovery.chip.bedroomsOpen'
                    : 'discovery.chip.bedrooms',
                { count: filters.bedrooms },
            ),
            ['bedrooms'],
        );
    }

    if (filters.bathrooms !== null) {
        add(
            'bathrooms',
            t(
                filters.bathrooms >= 4
                    ? 'discovery.chip.bathroomsOpen'
                    : 'discovery.chip.bathrooms',
                { count: filters.bathrooms },
            ),
            ['bathrooms'],
        );
    }

    if (filters.furnishing) {
        add('furnishing', t(`discovery.furnishing.${filters.furnishing}`), [
            'furnishing',
        ]);
    }

    if (filters.tenant_type) {
        add('tenant_type', t(`discovery.tenant.${filters.tenant_type}`), [
            'tenant_type',
        ]);
    }

    if (filters.min_size !== null || filters.max_size !== null) {
        add(
            'size',
            t('discovery.chip.size', {
                min:
                    filters.min_size !== null
                        ? formatNumber(filters.min_size, locale)
                        : '0',
                max:
                    filters.max_size !== null
                        ? formatNumber(filters.max_size, locale)
                        : '∞',
            }),
            ['min_size', 'max_size'],
        );
    }

    if (filters.available_from) {
        add(
            'available_from',
            t('discovery.chip.availableBy', { date: filters.available_from }),
            ['available_from'],
        );
    }

    if (filters.parking) {
        add('parking', t('discovery.filters.parking'), ['parking']);
    }

    if (filters.lift) {
        add('lift', t('discovery.filters.lift'), ['lift']);
    }

    if (filters.verified) {
        add('verified', t('discovery.filters.verified'), ['verified']);
    }

    if (filters.lat !== null && filters.lng !== null) {
        add(
            'near',
            filters.radius
                ? t('discovery.chip.nearRadius', {
                      distance: formatDecimal(filters.radius, locale, 0),
                  })
                : t('discovery.chip.near'),
            ['lat', 'lng', 'radius'],
        );
    }

    return chips;
}
