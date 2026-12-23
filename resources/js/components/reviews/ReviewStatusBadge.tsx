import { Badge } from '@/components/ui/Badge';
import type { BadgeTone } from '@/components/ui/Badge';
import { useT } from '@/hooks/useT';
import type { ReviewStatus } from '@/types/reviews';

const tones: Record<ReviewStatus, BadgeTone> = {
    pending: 'warning',
    approved: 'success',
    rejected: 'danger',
    hidden: 'neutral',
};

/** Coloured, labelled badge for a review status. */
export function ReviewStatusBadge({ status }: { status: ReviewStatus }) {
    const t = useT();

    return (
        <Badge tone={tones[status] ?? 'neutral'}>
            {t(`reviews.status.${status}`)}
        </Badge>
    );
}
