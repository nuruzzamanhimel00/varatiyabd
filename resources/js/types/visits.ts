import type { PaginatedData } from './engagement';

export type VisitStatus =
    | 'pending'
    | 'accepted'
    | 'rejected'
    | 'rescheduled'
    | 'completed'
    | 'cancelled';

export type VisitTab = 'received' | 'sent';

export type VisitAction =
    | 'accept'
    | 'reject'
    | 'reschedule'
    | 'complete'
    | 'cancel'
    | 'accept_reschedule';

/** What the booking form may offer (the server validates the same window). */
export type VisitWindow = {
    min_date: string;
    max_date: string;
    earliest_time: string;
    latest_time: string;
};

/** One request on "My visits". The counterpart's phone is only set once accepted. */
export type VisitRow = {
    id: number;
    status: VisitStatus;
    preferred_date: string;
    preferred_time: string;
    suggested_date: string | null;
    suggested_time: string | null;
    message: string | null;
    seller_note: string | null;
    created_at: string | null;
    responded_at: string | null;
    /** The other person: the buyer on "received", the owner on "sent". */
    counterpart_name: string;
    counterpart_phone: string | null;
    /** The buyer chose to share a phone number (shown once accepted). */
    shared_phone: boolean;
    actions: Record<VisitAction, boolean>;
    property: {
        id: number;
        title: string;
        /** Null when the listing is no longer public (no link is offered). */
        slug: string | null;
        thumb_url: string | null;
        available: boolean;
    };
};

export type VisitCounts = {
    received: number;
    received_pending: number;
    sent: number;
};

export type AdminVisitRow = {
    id: number;
    status: VisitStatus;
    preferred_date: string;
    preferred_time: string;
    suggested_date: string | null;
    suggested_time: string | null;
    created_at: string | null;
    buyer_name: string;
    seller_name: string;
    property: { id: number; title: string };
};

export type VisitIndexProps = {
    tab: VisitTab;
    status: VisitStatus | null;
    statuses: VisitStatus[];
    counts: VisitCounts;
    visits: PaginatedData<VisitRow>;
    window: VisitWindow;
};

export type VisitStoreResponse = {
    visit_request_id: number;
    status: VisitStatus;
    message: string;
};
