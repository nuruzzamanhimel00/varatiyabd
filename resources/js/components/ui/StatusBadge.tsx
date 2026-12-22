import {
    Archive,
    BadgeCheck,
    CircleDashed,
    Clock,
    Home,
    OctagonX,
    PauseCircle,
    PencilLine,
    XCircle,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { hasKey } from '@/i18n';
import { useT } from '@/hooks/useT';
import { Badge } from './Badge';
import type { BadgeProps, BadgeTone } from './Badge';

type StatusStyle = { tone: BadgeTone; icon: ReactNode };

/**
 * Account statuses (pending/approved/rejected/suspended/blocked) and property
 * statuses (draft/pending/approved/rejected/rented/unavailable/expired/archived).
 */
const statusStyles: Record<string, StatusStyle> = {
    approved: { tone: 'success', icon: <BadgeCheck aria-hidden="true" /> },
    pending: { tone: 'warning', icon: <Clock aria-hidden="true" /> },
    rejected: { tone: 'danger', icon: <XCircle aria-hidden="true" /> },
    changes_requested: {
        tone: 'warning',
        icon: <PencilLine aria-hidden="true" />,
    },
    suspended: { tone: 'warning', icon: <PauseCircle aria-hidden="true" /> },
    blocked: { tone: 'danger', icon: <OctagonX aria-hidden="true" /> },
    draft: { tone: 'neutral', icon: <CircleDashed aria-hidden="true" /> },
    rented: { tone: 'info', icon: <Home aria-hidden="true" /> },
    unavailable: { tone: 'neutral', icon: <PauseCircle aria-hidden="true" /> },
    expired: { tone: 'neutral', icon: <Clock aria-hidden="true" /> },
    archived: { tone: 'neutral', icon: <Archive aria-hidden="true" /> },
};

export type StatusBadgeProps = Omit<BadgeProps, 'tone' | 'icon' | 'children'> & {
    status: string;
};

/** Badge for a status string: coloured, iconed and labelled via `status.<name>`. */
export function StatusBadge({ status, ...props }: StatusBadgeProps) {
    const t = useT();
    const style = statusStyles[status] ?? {
        tone: 'neutral' as const,
        icon: <CircleDashed aria-hidden="true" />,
    };
    const key = `status.${status}`;

    return (
        <Badge tone={style.tone} icon={style.icon} {...props}>
            {hasKey(key) ? t(key) : status}
        </Badge>
    );
}
