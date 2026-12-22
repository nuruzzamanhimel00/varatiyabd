import type { Locale } from '@/types/shared';
import type { PaginatorLink } from '@/types/pagination';

/** A row from the public `reference.*` endpoints. */
export type ReferenceRow = {
    id: number;
    slug: string;
    name_bn: string;
    name_en: string;
};

/** Laravel paginator as serialised by Inertia. */
export type Paginated<T> = {
    data: T[];
    links: PaginatorLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

export type CategorySummary = ReferenceRow & {
    icon: string | null;
    is_active: boolean;
    sort_order: number;
    subcategories_count: number;
    attributes_count: number;
    properties_count: number;
};

export type SubcategoryRow = ReferenceRow & {
    icon: string | null;
    is_active: boolean;
    sort_order: number;
    properties_count: number;
};

export type AttributeType = 'text' | 'number' | 'select' | 'boolean';

export type AttributeOption = {
    value: string;
    label_bn: string;
    label_en: string;
};

export type AttributeRow = {
    id: number;
    key: string;
    label_bn: string;
    label_en: string;
    type: AttributeType;
    options: AttributeOption[] | null;
    is_required: boolean;
    is_filterable: boolean;
    is_active: boolean;
    sort_order: number;
    values_count: number;
    /** Subcategories the field is limited to; empty means the whole category. */
    subcategory_ids: number[];
};

export type LocationLevel =
    | 'division'
    | 'district'
    | 'city'
    | 'upazila'
    | 'area';

export type LocationRow = ReferenceRow & {
    is_active: boolean;
    sort_order: number;
    latitude: number | null;
    longitude: number | null;
    city_id: number | null;
    children_count: number;
    properties_count: number;
    can_delete: boolean;
};

export type BreadcrumbItem = ReferenceRow & { level: LocationLevel };

/** Name of a bilingual row in the active locale. */
export function localizedName(
    row: { name_bn: string; name_en: string },
    locale: Locale,
): string {
    return locale === 'bn' ? row.name_bn : row.name_en;
}

/** Label of a bilingual attribute or option in the active locale. */
export function localizedLabel(
    row: { label_bn: string; label_en: string },
    locale: Locale,
): string {
    return locale === 'bn' ? row.label_bn : row.label_en;
}
