import type { Paginated } from './discovery';

export type ReviewSummary = {
    average: number;
    count: number;
    /** Approved reviews per star, keyed 1 to 5. */
    distribution: Record<string, number>;
};

export type ReviewReply = { body: string; at: string | null };

/** `ReviewPresenter::publicReview()`: plain text only, reviewer shown as "First L.". */
export type PublicReview = {
    id: number;
    rating: number;
    title: string | null;
    body: string;
    reviewer: string;
    published_at: string | null;
    reply: ReviewReply | null;
    is_mine: boolean;
    can_report: boolean;
};

export type ReviewViewer = {
    signed_in: boolean;
    can_review: boolean;
    reason: string | null;
    message: string | null;
    pending: number;
    min_text_length: number;
    body_max: number;
};

/** The `reviews` prop of the seller profile; absent while the module is off. */
export type SellerReviewsProps = {
    seller_id: number;
    summary: ReviewSummary;
    list: Paginated<PublicReview>;
    viewer: ReviewViewer;
};

export type ReviewStatus = 'pending' | 'approved' | 'rejected' | 'hidden';

export type SellerReviewRow = PublicReview & {
    status: ReviewStatus;
    can_reply: boolean;
};

export type AdminReviewRow = {
    id: number;
    status: ReviewStatus;
    rating: number;
    title: string | null;
    body: string;
    reviewer_name: string;
    seller_name: string;
    seller_id: number;
    created_at: string | null;
    moderated_by: string | null;
    moderation_note: string | null;
    open_reports: number;
    transitions: ReviewStatus[];
};

export type ReviewReportReason =
    | 'spam'
    | 'offensive'
    | 'fake'
    | 'personal_info'
    | 'other';

export type ReviewReportStatus = 'open' | 'dismissed' | 'actioned';

export type AdminReviewReportRow = {
    id: number;
    status: ReviewReportStatus;
    reason: ReviewReportReason;
    note: string | null;
    created_at: string | null;
    reporter_name: string;
    handled_by: string | null;
    resolution_note: string | null;
    is_closed: boolean;
    review: {
        id: number;
        status: ReviewStatus;
        rating: number;
        title: string | null;
        body: string;
        reviewer_name: string;
        seller_name: string;
    };
};
