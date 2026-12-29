import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { CountUp } from '@/components/motion/CountUp';
import { cn } from '@/lib/utils';

export type StatCardProps = {
    label: string;
    /** A number counts up to its value; a string is shown as it is. */
    value: string | number;
    /** Small line under the number, e.g. a 30-day figure. */
    hint?: string;
    icon: ReactNode;
    /** Makes the whole card a link (44px+ target, visible focus). */
    href?: string;
    /** `attention` marks a queue that waits for a decision. */
    tone?: 'default' | 'attention';
    className?: string;
};

/**
 * KPI tile: icon, label, big number, optional hint. A link when `href` is
 * given. Attention is conveyed by colour, border and the caller's label text,
 * never by colour alone.
 */
export function StatCard({
    label,
    value,
    hint,
    icon,
    href,
    tone = 'default',
    className,
}: StatCardProps) {
    const classes = cn(
        'flex h-full min-h-11 items-start gap-4 rounded-card border p-4 shadow-card sm:p-5',
        tone === 'attention'
            ? 'border-warning-border bg-warning-bg'
            : 'border-line bg-surface',
        href && 'transition-shadow duration-150 hover:shadow-raised',
        className,
    );

    const body = (
        <>
            <span
                aria-hidden="true"
                className={cn(
                    'flex size-11 shrink-0 items-center justify-center rounded-control [&>svg]:size-6',
                    tone === 'attention'
                        ? 'bg-surface text-warning-fg'
                        : 'bg-brand-50 text-brand-700',
                )}
            >
                {icon}
            </span>
            <span className="min-w-0 space-y-0.5">
                <span className="block text-sm font-medium text-ink-muted">
                    {label}
                </span>
                <span className="block text-3xl font-bold text-ink">
                    {typeof value === 'number' ? (
                        <CountUp value={value} />
                    ) : (
                        value
                    )}
                </span>
                {hint ? (
                    <span className="block text-sm text-ink-muted">{hint}</span>
                ) : null}
            </span>
        </>
    );

    if (href) {
        return (
            <AppLink href={href} className={classes}>
                {body}
            </AppLink>
        );
    }

    return <div className={classes}>{body}</div>;
}
