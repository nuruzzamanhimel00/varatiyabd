import { Badge } from '@/components/ui/Badge';
import type { BadgeTone } from '@/components/ui/Badge';
import { useT } from '@/hooks/useT';
import type {
    ContactMessageStatus,
    TicketPriority,
    TicketStatus,
} from '@/types/support';

const statusTones: Record<TicketStatus, BadgeTone> = {
    open: 'warning',
    in_progress: 'info',
    waiting_for_user: 'accent',
    resolved: 'success',
    closed: 'neutral',
};

const priorityTones: Record<TicketPriority, BadgeTone> = {
    low: 'neutral',
    normal: 'brand',
    high: 'warning',
    urgent: 'danger',
};

const contactTones: Record<ContactMessageStatus, BadgeTone> = {
    new: 'warning',
    read: 'info',
    replied: 'success',
    archived: 'neutral',
};

/** Coloured, labelled badge for a ticket status. */
export function TicketStatusBadge({ status }: { status: TicketStatus }) {
    const t = useT();

    return (
        <Badge tone={statusTones[status] ?? 'neutral'}>
            {t(`support.status.${status}`)}
        </Badge>
    );
}

/** Coloured, labelled badge for a ticket priority. */
export function TicketPriorityBadge({
    priority,
}: {
    priority: TicketPriority;
}) {
    const t = useT();

    return (
        <Badge tone={priorityTones[priority] ?? 'neutral'}>
            {t(`support.priority.${priority}`)}
        </Badge>
    );
}

/** Coloured, labelled badge for a contact message status. */
export function ContactStatusBadge({
    status,
}: {
    status: ContactMessageStatus;
}) {
    const t = useT();

    return (
        <Badge tone={contactTones[status] ?? 'neutral'}>
            {t(`support.contactStatus.${status}`)}
        </Badge>
    );
}
