import type { InquiryStatus } from './engagement';
import type { PropertyCardData } from './property';

/** Which dashboard sections the signed-in account sees. */
export type DashboardSections = {
    seller: boolean;
    buyer: boolean;
    admin: boolean;
};

/** One recent inquiry. Carries a name only, never a phone number or email. */
export type DashboardInquiry = {
    id: number;
    status: InquiryStatus;
    counterpart_name: string;
    property_title: string;
    message: string | null;
    created_at: string | null;
};

export type AttentionReason =
    | 'rejected'
    | 'changes_requested'
    | 'expiring'
    | 'expired';

export type AttentionItem = {
    id: number;
    title: string;
    status: string;
    reason: AttentionReason;
    note: string | null;
    expires_at: string | null;
};

export type SellerOverview = {
    status_counts: Record<string, number>;
    total_listings: number;
    attention: { total: number; items: AttentionItem[] };
    inquiries: { total: number; new: number; recent: DashboardInquiry[] };
};

/** Deferred: shape of `App\Services\SellerStats::for()`. */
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

export type BuyerOverview = {
    favourites_count: number;
    saved: PropertyCardData[];
    inquiries: { total: number; recent: DashboardInquiry[] };
};

export type AdminStatsData = {
    users: { total: number; new_7d: number; by_status: Record<string, number> };
    properties: {
        total: number;
        new_7d: number;
        by_status: Record<string, number>;
    };
    reports: { open: number; reviewing: number };
    inquiries: { last_7d: number; last_30d: number };
    support: {
        open_tickets: number;
        new_messages: number;
        pending_visits: number;
    };
};

export type ActivityEntry = {
    id: number;
    action: string;
    actor_name: string | null;
    subject_type: string | null;
    subject_id: number | null;
    created_at: string | null;
};
