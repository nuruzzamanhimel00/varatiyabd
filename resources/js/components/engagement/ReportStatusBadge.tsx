import { Badge } from '@/components/ui/Badge';
import type { BadgeTone } from '@/components/ui/Badge';
import { useT } from '@/hooks/useT';
import type { ReportStatus } from '@/types/engagement';

const tones: Record<ReportStatus, BadgeTone> = {
    open: 'warning',
    reviewing: 'info',
    resolved: 'success',
    dismissed: 'neutral',
};

/** Coloured, labelled badge for a report status. */
export function ReportStatusBadge({ status }: { status: ReportStatus }) {
    const t = useT();

    return (
        <Badge tone={tones[status] ?? 'neutral'}>
            {t(`engagement.report.status.${status}`)}
        </Badge>
    );
}
