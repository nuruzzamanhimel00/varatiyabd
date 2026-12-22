import type { PaginatorLink } from './pagination';

/** Listing statuses (PropertyStatus enum). */
export type ListingStatus =
    | 'draft'
    | 'pending'
    | 'approved'
    | 'rejected'
    | 'changes_requested'
    | 'rented'
    | 'unavailable'
    | 'expired'
    | 'archived';

export type SellerAbility =
    | 'update'
    | 'submit'
    | 'renew'
    | 'markRented'
    | 'markUnavailable'
    | 'reactivate'
    | 'delete';

export type SellerPropertyRow = {
    id: number;
    title: string;
    status: ListingStatus;
    monthly_rent: number;
    category_name: string | null;
    location_label: string | null;
    cover_url: string | null;
    expires_at: string | null;
    updated_at: string | null;
    rejection_reason: string | null;
    views_count: number;
    can: Record<SellerAbility, boolean>;
};

export type Paginator<T> = {
    data: T[];
    links: PaginatorLink[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

export type SellerPropertyIndexProps = {
    properties: Paginator<SellerPropertyRow>;
    filter: ListingStatus | null;
    statuses: ListingStatus[];
    counts: Partial<Record<ListingStatus, number>>;
    total: number;
};

export type ReferenceRow = {
    id: number;
    slug: string;
    name_bn: string;
    name_en: string;
};

export type AttributeOption = {
    value: string;
    label_bn: string;
    label_en: string;
};

export type AttributeDefinition = {
    id: number;
    key: string;
    label_bn: string;
    label_en: string;
    type: 'text' | 'number' | 'select' | 'boolean' | 'integer';
    options: Array<AttributeOption | string> | null;
    is_required: boolean;
    /** Subcategories the field is limited to; empty means every subcategory. */
    subcategory_ids: number[];
};

export type CategoryRow = {
    id: number;
    slug: string;
    name_bn: string;
    name_en: string;
    subcategories: Array<{
        id: number;
        category_id: number;
        name_bn: string;
        name_en: string;
    }>;
    attributes: AttributeDefinition[];
};

export type LocationLists = {
    divisions: ReferenceRow[];
    districts: ReferenceRow[];
    cities: ReferenceRow[];
    upazilas: ReferenceRow[];
    areas: ReferenceRow[];
};

export type PropertyImageRow = {
    id: number;
    url: string;
    thumb_url: string;
    is_cover: boolean;
    sort_order: number;
    width: number | null;
    height: number | null;
};

export type ImageLimits = {
    max_count: number;
    max_kb: number;
    mimes: string[];
    min_width: number;
    min_height: number;
};

/** Listing values as the server sends them for editing. */
export type PropertyFormValues = {
    id: number;
    title: string;
    description: string;
    category_id: number;
    subcategory_id: number | null;
    size_sqft: number | null;
    monthly_rent: number;
    advance_rent: number | null;
    security_deposit: number | null;
    service_charge: number | null;
    utility_bill: number | null;
    other_charges: number | null;
    available_from: string | null;
    division_id: number;
    district_id: number;
    city_id: number | null;
    upazila_id: number | null;
    area_id: number | null;
    road_address: string | null;
    full_address: string;
    latitude: number | null;
    longitude: number | null;
    contact_phone: string | null;
    whatsapp_number: string | null;
    show_phone: boolean;
    bedrooms: number | null;
    bathrooms: number | null;
    balcony: number | null;
    floor_number: number | null;
    total_floors: number | null;
    furnishing: string | null;
    tenant_type: string | null;
    has_parking: boolean;
    has_lift: boolean;
    attributes: Record<string, string>;
    expires_at: string | null;
};

export type PropertyFormPageProps = {
    property: PropertyFormValues | null;
    status: ListingStatus;
    rejection_reason: string | null;
    can: Partial<Record<SellerAbility, boolean>>;
    categories: CategoryRow[];
    locations: LocationLists;
    images: PropertyImageRow[];
    limits: ImageLimits;
    options: { furnishing: string[]; tenant_type: string[] };
    reapproval_fields: string[];
    bounds: { lat: [number, number]; lng: [number, number] };
    default_phone: string | null;
};

/** Everything the wizard keeps in its form state (strings for inputs). */
export type PropertyFormData = {
    title: string;
    description: string;
    category_id: string;
    subcategory_id: string;
    size_sqft: string;
    monthly_rent: string;
    advance_rent: string;
    security_deposit: string;
    service_charge: string;
    utility_bill: string;
    other_charges: string;
    available_from: string;
    division_id: string;
    district_id: string;
    city_id: string;
    upazila_id: string;
    area_id: string;
    road_address: string;
    full_address: string;
    latitude: string;
    longitude: string;
    contact_phone: string;
    whatsapp_number: string;
    show_phone: boolean;
    bedrooms: string;
    bathrooms: string;
    balcony: string;
    floor_number: string;
    total_floors: string;
    furnishing: string;
    tenant_type: string;
    has_parking: boolean;
    has_lift: boolean;
    attributes: Record<string, string | boolean>;
    submit: boolean;
};

export type AdminPropertyRow = {
    id: number;
    title: string;
    status: ListingStatus;
    monthly_rent: number;
    category_name: string | null;
    location_label: string | null;
    owner_name: string;
    owner_status: string;
    images_count: number;
    cover_url: string | null;
    submitted_at: string | null;
};

export type AdminPropertyIndexProps = {
    properties: Paginator<AdminPropertyRow>;
    filters: {
        status: ListingStatus | 'all';
        category: number | null;
        search: string;
    };
    statuses: ListingStatus[];
    counts: Partial<Record<ListingStatus, number>>;
    categories: Array<{ id: number; name_bn: string; name_en: string }>;
};

export type HistoryEntry = {
    id: number;
    from_status: ListingStatus | null;
    to_status: ListingStatus;
    note: string | null;
    is_internal: boolean;
    changed_by: string | null;
    created_at: string | null;
};

export type AdminPropertyDetail = {
    id: number;
    title: string;
    description: string;
    status: ListingStatus;
    is_archived: boolean;
    rejection_reason: string | null;
    category_name: string | null;
    subcategory_name: string | null;
    monthly_rent: number;
    advance_rent: number | null;
    security_deposit: number | null;
    service_charge: number | null;
    utility_bill: number | null;
    other_charges: number | null;
    size_sqft: number | null;
    available_from: string | null;
    bedrooms: number | null;
    bathrooms: number | null;
    balcony: number | null;
    floor_number: number | null;
    total_floors: number | null;
    furnishing: string | null;
    tenant_type: string | null;
    has_parking: boolean;
    has_lift: boolean;
    location: string[];
    road_address: string | null;
    full_address: string;
    latitude: number | null;
    longitude: number | null;
    contact_phone: string | null;
    whatsapp_number: string | null;
    show_phone: boolean;
    created_at: string | null;
    published_at: string | null;
    expires_at: string | null;
    attributes: Array<{
        label_bn: string;
        label_en: string;
        type: string;
        value: string;
        options: Array<AttributeOption | string> | null;
    }>;
    images: Array<{
        id: number;
        url: string;
        thumb_url: string;
        is_cover: boolean;
    }>;
};

export type AdminPropertyShowProps = {
    property: AdminPropertyDetail;
    owner: {
        id: number;
        name: string;
        status: string;
        is_verified: boolean;
        joined_at: string | null;
        listings_count: number;
        is_self: boolean;
    };
    history: HistoryEntry[];
    can: Record<
        'approve' | 'reject' | 'requestChanges' | 'addNote' | 'adminArchive',
        boolean
    >;
    blockers: Record<string, string>;
};
