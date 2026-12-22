import type { Locale } from '@/types/shared';
import type {
    AttributeDefinition,
    AttributeOption,
    CategoryRow,
    PropertyFormData,
    PropertyFormValues,
} from '@/types/seller-property';

export const STEP_IDS = [
    'basics',
    'details',
    'pricing',
    'location',
    'contact',
    'photos',
    'review',
] as const;

export type StepId = (typeof STEP_IDS)[number];

/** Fields (and server error keys) whose edit sends an approved listing back to review. */
export const LOCKED_WHEN_CLOSED = [
    'title',
    'description',
    'category_id',
    'subcategory_id',
    'size_sqft',
    'monthly_rent',
    'division_id',
    'district_id',
    'city_id',
    'upazila_id',
    'area_id',
    'latitude',
    'longitude',
] as const;

const text = (value: string | number | null | undefined): string =>
    value === null || value === undefined ? '' : String(value);

export function emptyFormData(defaultPhone: string | null): PropertyFormData {
    return {
        title: '',
        description: '',
        category_id: '',
        subcategory_id: '',
        size_sqft: '',
        monthly_rent: '',
        advance_rent: '',
        security_deposit: '',
        service_charge: '',
        utility_bill: '',
        other_charges: '',
        available_from: '',
        division_id: '',
        district_id: '',
        city_id: '',
        upazila_id: '',
        area_id: '',
        road_address: '',
        full_address: '',
        latitude: '',
        longitude: '',
        contact_phone: text(defaultPhone),
        whatsapp_number: '',
        show_phone: true,
        bedrooms: '',
        bathrooms: '',
        balcony: '',
        floor_number: '',
        total_floors: '',
        furnishing: '',
        tenant_type: '',
        has_parking: false,
        has_lift: false,
        attributes: {},
        submit: false,
    };
}

export function formDataFrom(
    property: PropertyFormValues | null,
    defaultPhone: string | null,
): PropertyFormData {
    if (property === null) {
        return emptyFormData(defaultPhone);
    }

    return {
        title: property.title,
        description: property.description,
        category_id: text(property.category_id),
        subcategory_id: text(property.subcategory_id),
        size_sqft: text(property.size_sqft),
        monthly_rent: text(property.monthly_rent),
        advance_rent: text(property.advance_rent),
        security_deposit: text(property.security_deposit),
        service_charge: text(property.service_charge),
        utility_bill: text(property.utility_bill),
        other_charges: text(property.other_charges),
        available_from: text(property.available_from),
        division_id: text(property.division_id),
        district_id: text(property.district_id),
        city_id: text(property.city_id),
        upazila_id: text(property.upazila_id),
        area_id: text(property.area_id),
        road_address: text(property.road_address),
        full_address: property.full_address,
        latitude: text(property.latitude),
        longitude: text(property.longitude),
        contact_phone: text(property.contact_phone),
        whatsapp_number: text(property.whatsapp_number),
        show_phone: property.show_phone,
        bedrooms: text(property.bedrooms),
        bathrooms: text(property.bathrooms),
        balcony: text(property.balcony),
        floor_number: text(property.floor_number),
        total_floors: text(property.total_floors),
        furnishing: text(property.furnishing),
        tenant_type: text(property.tenant_type),
        has_parking: property.has_parking,
        has_lift: property.has_lift,
        attributes: { ...property.attributes },
        submit: false,
    };
}

export function categoryOf(
    categories: CategoryRow[],
    id: string,
): CategoryRow | undefined {
    return categories.find((category) => String(category.id) === id);
}

/**
 * Attribute definitions of the category that apply to the chosen subcategory:
 * unscoped ones always, scoped ones only for their own subcategories.
 */
export function attributesFor(
    category: CategoryRow | undefined,
    subcategoryId: string,
): AttributeDefinition[] {
    return (category?.attributes ?? []).filter(
        (definition) =>
            definition.subcategory_ids.length === 0 ||
            definition.subcategory_ids.map(String).includes(subcategoryId),
    );
}

/** Keep only the attribute values that still apply to the chosen subcategory. */
export function pruneAttributes(
    category: CategoryRow | undefined,
    subcategoryId: string,
    values: Record<string, string | boolean>,
): Record<string, string | boolean> {
    const allowed = new Set(
        attributesFor(category, subcategoryId).map((definition) =>
            String(definition.id),
        ),
    );

    return Object.fromEntries(
        Object.entries(values).filter(([id]) => allowed.has(id)),
    );
}

export function optionValue(option: AttributeOption | string): string {
    return typeof option === 'string' ? option : String(option.value);
}

export function optionLabel(
    option: AttributeOption | string,
    locale: Locale,
): string {
    if (typeof option === 'string') {
        return option;
    }

    return locale === 'en' ? option.label_en : option.label_bn;
}

export function pickName(
    row: { name_bn: string; name_en: string },
    locale: Locale,
): string {
    return locale === 'en' ? row.name_en : row.name_bn;
}

/** Which wizard step shows the field behind a server error key. */
export function stepForError(key: string): StepId {
    if (key.startsWith('attributes.') || key === 'blockers.attributes') {
        return 'details';
    }

    if (key.startsWith('blockers.location')) {
        return 'location';
    }

    if (key.startsWith('blockers.') || key === 'status' || key === 'images') {
        return key === 'images' ||
            key.startsWith('blockers.images') ||
            key === 'blockers.cover'
            ? 'photos'
            : 'review';
    }

    const map: Record<string, StepId> = {
        title: 'basics',
        description: 'basics',
        category_id: 'basics',
        subcategory_id: 'basics',
        size_sqft: 'details',
        bedrooms: 'details',
        bathrooms: 'details',
        balcony: 'details',
        floor_number: 'details',
        total_floors: 'details',
        furnishing: 'details',
        tenant_type: 'details',
        has_parking: 'details',
        has_lift: 'details',
        available_from: 'details',
        monthly_rent: 'pricing',
        advance_rent: 'pricing',
        security_deposit: 'pricing',
        service_charge: 'pricing',
        utility_bill: 'pricing',
        other_charges: 'pricing',
        division_id: 'location',
        district_id: 'location',
        city_id: 'location',
        upazila_id: 'location',
        area_id: 'location',
        road_address: 'location',
        full_address: 'location',
        latitude: 'location',
        longitude: 'location',
        contact_phone: 'contact',
        whatsapp_number: 'contact',
        show_phone: 'contact',
    };

    return map[key] ?? 'review';
}

/** Parse "23.7465" (Latin or Bangla digits) into a number, or null. */
export function parseCoordinate(value: string): number | null {
    const normalised = value
        .trim()
        .replace(/[০-৯]/g, (digit) => String('০১২৩৪৫৬৭৮৯'.indexOf(digit)));

    if (normalised === '') {
        return null;
    }

    const parsed = Number(normalised);

    return Number.isFinite(parsed) ? parsed : null;
}
