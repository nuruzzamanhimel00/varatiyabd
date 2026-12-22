export type PropertyCardData = {
    id: number;
    slug: string;
    title: string;
    cover_url: string | null;
    monthly_rent: number;
    category_name: string;
    location_label: string;
    bedrooms: number | null;
    bathrooms: number | null;
    size_sqft: number | null;
    is_verified_owner: boolean;
    distance_km?: number | null;
    status?: string;
    /** Whether the signed-in viewer saved this listing (false for guests). */
    favourited?: boolean;
};
