import type { Paginated, SeoData } from './discovery';
import type { PropertyCardData } from './property';

/** Highest verification status of an account (`VerificationLevel` enum). */
export type VerificationLevel =
    | 'unverified'
    | 'email_verified'
    | 'phone_verified'
    | 'admin_verified';

/** `SellerProfileResource::verification()`. */
export type SellerVerification = {
    level: VerificationLevel;
    is_admin_verified: boolean;
};

/** Public seller profile (`SellerProfileResource`). Never has email or phone. */
export type SellerProfileData = {
    name: string;
    bio: string | null;
    avatar_url: string | null;
    member_since: string | null;
    verification: SellerVerification;
    active_count: number;
    previous_count: number;
    url: string;
};

/** A listing that is no longer available (`SellerProfileResource::previousListing()`). */
export type PreviousListing = {
    id: number;
    title: string;
    category_name: string;
    location_label: string;
    monthly_rent: number;
    status: 'rented' | 'expired';
};

export type SellerPageProps = {
    seller: SellerProfileData;
    listings: Paginated<PropertyCardData>;
    previous: PreviousListing[];
    seo: SeoData;
};
