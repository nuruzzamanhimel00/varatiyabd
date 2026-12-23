import type { PaginatorLink } from './pagination';
import type { PropertyCardData } from './property';
import type { SellerVerification } from './seller';

/** A reference row (category, division, ...) already named in the page locale. */
export type Option = { id: number; slug: string; name: string };

export type CategoryOption = Option & {
    icon: string | null;
    subcategories: Option[];
};

/** Option lists for the filter form (`FilterOptions::lists()`). */
export type FilterLists = {
    categories: CategoryOption[];
    divisions: Option[];
    furnishing: string[];
    tenantTypes: string[];
};

export type SortKey =
    | 'newest'
    | 'rent_asc'
    | 'rent_desc'
    | 'largest'
    | 'nearest';

/** The validated search criteria echoed by the server (`PropertyFilters::toArray()`). */
export type SearchFilters = {
    q: string | null;
    category: string | null;
    subcategory: string | null;
    division: number | null;
    district: number | null;
    upazila: number | null;
    area: number | null;
    min_rent: number | null;
    max_rent: number | null;
    bedrooms: number | null;
    bathrooms: number | null;
    furnishing: string | null;
    tenant_type: string | null;
    min_size: number | null;
    max_size: number | null;
    available_from: string | null;
    parking: boolean;
    lift: boolean;
    verified: boolean;
    lat: number | null;
    lng: number | null;
    radius: number | null;
    sort: SortKey;
};

type ChainEntry = { id: number; name: string } | null;

/** Names of the selected category and location chain (`FilterOptions::selected()`). */
export type SelectedFilters = {
    category: { slug: string; name: string } | null;
    subcategory: { slug: string; name: string } | null;
    division: ChainEntry;
    district: ChainEntry;
    upazila: ChainEntry;
    area: ChainEntry;
};

export type Paginated<T> = {
    data: T[];
    links: PaginatorLink[];
    total: number;
    from: number | null;
    to: number | null;
    current_page: number;
    last_page: number;
    per_page: number;
};

export type SeoAlternate = { hreflang: string; href: string };

/** The `seo` page prop (`PageSeo::make()`), rendered by `<Seo>`. */
export type SeoData = {
    title: string;
    description: string;
    canonical: string;
    robots: string;
    image: string | null;
    type: string;
    alternates: SeoAlternate[];
    json_ld: Record<string, unknown> | null;
    site_name?: string;
    og_locale?: string;
    og_locale_alternates?: string[];
};

export type RelatedLink = { label: string; url: string };

export type LandingData = {
    heading: string;
    intro: string;
    related: RelatedLink[];
    relatedTitle: string;
};

export type CategoryTile = {
    id: number;
    slug: string;
    icon: string | null;
    name: string;
    count: number;
};

export type PopularArea = {
    kind: string;
    slug: string;
    name: string;
    parent: string | null;
    count: number;
};

export type DetailImage = {
    id: number;
    url: string;
    thumb_url: string;
    alt: string;
    width: number | null;
    height: number | null;
};

export type PropertyDetail = {
    id: number;
    slug: string;
    title: string;
    description: string;
    is_rented: boolean;
    category: { name: string | null; subcategory: string | null };
    monthly_rent: number;
    advance_rent: number | null;
    security_deposit: number | null;
    service_charge: number | null;
    utility_bill: number | null;
    other_charges: number | null;
    size_sqft: number | null;
    bedrooms: number | null;
    bathrooms: number | null;
    balcony: number | null;
    floor_number: number | null;
    total_floors: number | null;
    furnishing: string | null;
    tenant_type: string | null;
    has_parking: boolean;
    has_lift: boolean;
    available_from: string | null;
    published_at: string | null;
    updated_at: string | null;
    location: {
        label: string;
        full_address: string;
        road_address: string | null;
        division: string | null;
        district: string | null;
        upazila: string | null;
        area: string | null;
    };
    coordinates: { lat: number; lng: number } | null;
    images: DetailImage[];
    attributes: { label: string; value: string }[];
    amenities: string[];
    seller: {
        name: string | null;
        avatar_url: string | null;
        member_since: string | null;
        is_verified: boolean;
        verification: SellerVerification | null;
        profile_url: string | null;
    };
    breadcrumbs: RelatedLink[];
};

/** A card plus coordinates, as returned by `GET /map-search/data`. */
export type MapProperty = PropertyCardData & {
    latitude: number;
    longitude: number;
};

export type MapResponse = {
    data: MapProperty[];
    meta: {
        total: number;
        shown: number;
        limit: number;
        truncated: boolean;
        center: { lat: number; lng: number } | null;
        radius_km: number | null;
    };
};

export type LatLng = { lat: number; lng: number };
