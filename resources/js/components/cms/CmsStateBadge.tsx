import { CalendarClock, CircleCheck, FileText } from 'lucide-react';
import { Badge } from '@/components/ui/Badge';
import { useT } from '@/hooks/useT';
import type { CmsState } from '@/types/cms';

const STATES = {
    live: { tone: 'success', icon: CircleCheck },
    scheduled: { tone: 'info', icon: CalendarClock },
    draft: { tone: 'neutral', icon: FileText },
} as const;

/** Page state: live, scheduled (published for a future time) or draft. Never colour only. */
export function CmsStateBadge({ state }: { state: CmsState }) {
    const t = useT();
    const { tone, icon: Icon } = STATES[state];

    return (
        <Badge
            tone={tone}
            icon={<Icon aria-hidden="true" className="size-4" />}
        >
            {t(`cms.state.${state}`)}
        </Badge>
    );
}
