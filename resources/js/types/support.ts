import type { PaginatedData } from './engagement';

export type { PaginatedData };

export type TicketStatus =
    | 'open'
    | 'in_progress'
    | 'waiting_for_user'
    | 'resolved'
    | 'closed';

export type TicketPriority = 'low' | 'normal' | 'high' | 'urgent';

export type TicketCategory =
    | 'account_issue'
    | 'registration_issue'
    | 'login_issue'
    | 'property_listing_issue'
    | 'fake_listing'
    | 'seller_complaint'
    | 'buyer_complaint'
    | 'technical_issue'
    | 'other';

export type ContactMessageStatus = 'new' | 'read' | 'replied' | 'archived';

export type AttachmentFile = {
    id: number;
    name: string;
    mime: string;
    size: number;
    url: string;
};

/** One row of a ticket list (member and admin). */
export type TicketRow = {
    id: number;
    number: string;
    subject: string;
    category: TicketCategory;
    status: TicketStatus;
    priority: TicketPriority;
    created_at: string | null;
    last_reply_at: string | null;
};

export type AdminTicketRow = TicketRow & {
    user_name: string;
    assignee_name: string | null;
};

export type TicketProperty = {
    id: number;
    title: string;
    url: string | null;
};

export type TicketDetail = TicketRow & {
    description: string;
    closed_at: string | null;
    can_reply: boolean;
    can_close?: boolean;
    property: TicketProperty | null;
    attachments: AttachmentFile[];
};

export type AdminTicketDetail = TicketDetail & {
    owner: { id: number; name: string; email: string; phone: string | null };
    assigned_admin_id: number | null;
    assignee_name: string | null;
};

export type TicketMessage = {
    id: number;
    body: string;
    from: 'user' | 'staff';
    created_at: string | null;
    attachments: AttachmentFile[];
    /** Admin view only. */
    is_internal?: boolean;
    author_name?: string;
};

export type AdminOption = { id: number; name: string };

export type TicketListFilters = { status: TicketStatus | 'all' };

export type AdminTicketFilters = {
    status: TicketStatus | 'all';
    priority: TicketPriority | null;
    category: TicketCategory | null;
    assignee: string | null;
    q: string;
};

export type ContactMessageRow = {
    id: number;
    name: string;
    email: string;
    subject: string;
    excerpt: string;
    status: ContactMessageStatus;
    has_attachment: boolean;
    created_at: string | null;
};

export type ContactMessageDetail = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    subject: string;
    message: string;
    status: ContactMessageStatus;
    created_at: string | null;
    handled_at: string | null;
    handled_by: string | null;
    member: { id: number; name: string } | null;
    attachment: {
        name: string | null;
        mime: string | null;
        size: number | null;
        url: string;
    } | null;
};

export const TICKET_CATEGORIES: readonly TicketCategory[] = [
    'account_issue',
    'registration_issue',
    'login_issue',
    'property_listing_issue',
    'fake_listing',
    'seller_complaint',
    'buyer_complaint',
    'technical_issue',
    'other',
];
