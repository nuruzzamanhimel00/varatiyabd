import { AppLink } from '@/components/AppLink';
import { StatusBadge } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

export type StatusCountGridProps = {
    counts: Record<string, number>;
    /** Link target for one status (the filtered list). */
    hrefFor: (status: string) => string;
    /** Translation key of the aria-label (`:status`, `:count` params). */
    linkLabelKey: string;
    /** Statuses that wait for a decision are emphasised. */
    highlight?: string[];
};

/** One row per status: badge, count, link to the filtered list. */
export function StatusCountGrid({
    counts,
    hrefFor,
    linkLabelKey,
    highlight = [],
}: StatusCountGridProps) {
    const t = useT();
    const { locale } = useLocale();

    return (
        <ul className="grid gap-2 sm:grid-cols-2">
            {Object.entries(counts).map(([status, count]) => {
                const emphasised = highlight.includes(status) && count > 0;

                return (
                    <li key={status}>
                        <AppLink
                            href={hrefFor(status)}
                            aria-label={t(linkLabelKey, {
                                status: t(`status.${status}`),
                                count,
                            })}
                            className={cn(
                                'flex min-h-11 items-center justify-between gap-3 rounded-control border px-3 py-2 transition-colors hover:bg-surface-sunken',
                                emphasised
                                    ? 'border-warning-border bg-warning-bg'
                                    : 'border-line',
                            )}
                        >
                            <StatusBadge status={status} />
                            <span
                                className={cn(
                                    'text-lg text-ink',
                                    emphasised ? 'font-bold' : 'font-semibold',
                                    count === 0 && 'text-ink-muted',
                                )}
                            >
                                {formatNumber(count, locale)}
                            </span>
                        </AppLink>
                    </li>
                );
            })}
        </ul>
    );
}
