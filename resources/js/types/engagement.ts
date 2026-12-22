import type { PaginatorLink } from './pagination';
import type { PropertyCardData } from './property';

/** Laravel's LengthAwarePaginator as serialised for Inertia. */
export type PaginatedData<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginatorLink[];
};

export type InquiryContactType = 'call' | 'whatsapp' | 'form';

export type InquiryStatus =
    | 'new'
    | 'viewed'
    | 'contacted'
    | 'interested'
    | 'not_interested'
    | 'completed'
    | 'closed';

export type InquiryTab = 'received' | 'sent';

/** One row of the inquiry inbox. Never carries a phone number or email. */
export type InquiryRow = {
    id: number;
    status: InquiryStatus;
    contact_type: InquiryContactType;
    message: string | null;
    created_at: string | null;
    contacted_at: string | null;
    viewed_at: string | null;
    /** Sender's name on "Received", owner's name on "Sent". */
    counterpart_name: string;
    can_close: boolean;
    property: {
        id: number;
        title: string;
        /** Null when the listing is no longer public (no link is offered). */
        slug: string | null;
        thumb_url: string | null;
        available: boolean;
    };
};

export type InquiryCounts = {
    received: number;
    received_new: number;
    sent: number;
};

export type FavouriteRow = {
    id: number;
    property_id: number;
    saved_at: string | null;
    available: boolean;
    /** Null for listings that are no longer public. */
    property: PropertyCardData | null;
};

export type NotificationRow = {
    id: string;
    type: string;
    title_key: string | null;
    body_key: string | null;
    params: Record<string, string | number | boolean> | never[];
    /** Root-relative path (not yet localised), or null. */
    url: string | null;
    read_at: string | null;
    created_at: string | null;
};

export type ReportReason =
    | 'fake_property'
    | 'incorrect_information'
    | 'wrong_location'
    | 'duplicate_listing'
    | 'already_rented'
    | 'suspicious_seller'
    | 'inappropriate_content'
    | 'other';

export type ReportStatus = 'open' | 'reviewing' | 'resolved' | 'dismissed';

export type ReportListRow = {
    id: number;
    status: ReportStatus;
    reason: ReportReason;
    details: string | null;
    created_at: string | null;
    property: { id: number; title: string; status: string };
    reporter_name: string;
};

export type ReportDetail = {
    id: number;
    status: ReportStatus;
    reason: ReportReason;
    details: string | null;
    created_at: string | null;
    resolved_at: string | null;
    resolution_note: string | null;
    handled_by: string | null;
    reporter_name: string;
    is_closed: boolean;
};

export type ReportedProperty = {
    id: number;
    title: string;
    slug: string | null;
    status: string;
    is_public: boolean;
    is_deleted: boolean;
    owner_name: string;
    owner_id: number;
};

export type OtherReport = {
    id: number;
    reason: ReportReason;
    status: ReportStatus;
    reporter_name: string;
    created_at: string | null;
};

/**
 * The `engagement` prop of the details page. Never carries a phone number,
 * email or the owner's id: `is_owner` is decided on the server.
 */
export type ListingEngagementData = {
    is_owner: boolean;
    /** The signed-in viewer already saved this listing. */
    favourited: boolean;
    /** False for rented listings: contact, save and report are closed. */
    can_engage: boolean;
    contact_types: InquiryContactType[];
};

/** JSON returned by `inquiries.store`. `number` exists only for call/whatsapp. */
export type ContactRevealResponse = {
    inquiry_id: number;
    contact_type: InquiryContactType;
    created: boolean;
    number?: string | null;
    whatsapp_url?: string | null;
    message?: string;
};

/** Output of `SellerStats::for()` (the seller dashboard renders it in Wave 2). */
export type SellerStatsData = {
    totals: {
        views: number;
        inquiries: number;
        favourites: number;
        active_listings: number;
        pending_listings: number;
    };
    last_30_days: { views: number; inquiries: number; favourites: number };
    top_properties: {
        id: number;
        title: string;
        slug: string;
        views: number;
        views_30d: number;
        inquiries: number;
        favourites: number;
    }[];
};
