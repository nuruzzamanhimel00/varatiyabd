import { Archive, BadgeCheck, Clock, XCircle } from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/Badge';
import type { BadgeTone } from '@/components/ui/Badge';
import { useT } from '@/hooks/useT';
import type { PlaceStatus } from '@/types/places';

const styles: Record<PlaceStatus, { tone: BadgeTone; icon: ReactNode }> = {
    pending: { tone: 'warning', icon: <Clock aria-hidden="true" /> },
    verified: { tone: 'success', icon: <BadgeCheck aria-hidden="true" /> },
    rejected: { tone: 'danger', icon: <XCircle aria-hidden="true" /> },
    archived: { tone: 'neutral', icon: <Archive aria-hidden="true" /> },
};

/** Status chip for a place: colour, icon and text together. */
export function PlaceStatusBadge({ status }: { status: PlaceStatus }) {
    const t = useT();
    const style = styles[status];

    return (
        <Badge tone={style.tone} icon={style.icon}>
            {t(`places.status.${status}`)}
        </Badge>
    );
}
