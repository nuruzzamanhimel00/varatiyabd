import { Badge } from '@/components/ui/Badge';
import type { BadgeTone } from '@/components/ui/Badge';
import { useT } from '@/hooks/useT';
import type { InquiryStatus } from '@/types/engagement';

const tones: Record<InquiryStatus, BadgeTone> = {
    new: 'warning',
    viewed: 'neutral',
    contacted: 'info',
    interested: 'success',
    not_interested: 'neutral',
    completed: 'brand',
    closed: 'neutral',
};

/** Coloured, labelled badge for an inquiry status (colour is never the only cue). */
export function InquiryStatusBadge({ status }: { status: InquiryStatus }) {
    const t = useT();

    return (
        <Badge tone={tones[status] ?? 'neutral'}>
            {t(`engagement.inquiry.status.${status}`)}
        </Badge>
    );
}
