import { Badge } from '@/components/ui/Badge';
import type { BadgeTone } from '@/components/ui/Badge';
import { useT } from '@/hooks/useT';
import type { VisitStatus } from '@/types/visits';

const tones: Record<VisitStatus, BadgeTone> = {
    pending: 'warning',
    accepted: 'success',
    rejected: 'danger',
    rescheduled: 'info',
    completed: 'brand',
    cancelled: 'neutral',
};

/** Coloured, labelled badge for a visit status (colour is never the only cue). */
export function VisitStatusBadge({ status }: { status: VisitStatus }) {
    const t = useT();

    return (
        <Badge tone={tones[status] ?? 'neutral'}>
            {t(`visits.status.${status}`)}
        </Badge>
    );
}
