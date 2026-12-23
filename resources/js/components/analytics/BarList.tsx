import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocale } from '@/hooks/useLocale';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

export type BarListItem = {
    key: string;
    label: string;
    value: number;
    /** Optional second line under the label (a conversion rate, a status). */
    hint?: ReactNode;
    /** Makes the label a link. */
    href?: string;
};

export type BarListProps = {
    items: BarListItem[];
    /** Bar colour (a hex that holds 3:1 against white). */
    color: string;
    /** `ol` when the order carries meaning (a ranking or a funnel). */
    as?: 'ul' | 'ol';
    /** Accessible name of the list. */
    label: string;
    /** Shown instead of the list when `items` is empty. */
    empty: string;
};

/**
 * Horizontal bars for rankings and splits. Every row prints its label and its
 * value as text, so the bars are decoration and nothing needs hovering: the
 * numbers are readable on touch screens and by screen readers as they are.
 */
export function BarList({
    items,
    color,
    as: List = 'ul',
    label,
    empty,
}: BarListProps) {
    const { locale } = useLocale();

    if (items.length === 0) {
        return <p className="py-4 text-base text-ink-muted">{empty}</p>;
    }

    const max = Math.max(...items.map((item) => item.value), 1);

    return (
        <List aria-label={label} className="space-y-3">
            {items.map((item) => {
                const width =
                    item.value > 0 ? Math.max(2, (item.value / max) * 100) : 0;

                return (
                    <li key={item.key} className="space-y-1">
                        <div className="flex items-baseline justify-between gap-3">
                            <span className="min-w-0 text-base break-words text-ink">
                                {item.href ? (
                                    <AppLink
                                        href={item.href}
                                        className={cn(
                                            'font-medium text-brand-700 underline-offset-4 hover:underline',
                                        )}
                                    >
                                        {item.label}
                                    </AppLink>
                                ) : (
                                    item.label
                                )}
                            </span>
                            <span className="shrink-0 text-base font-bold text-ink tabular-nums">
                                {formatNumber(item.value, locale)}
                            </span>
                        </div>
                        <div
                            aria-hidden="true"
                            className="h-2.5 overflow-hidden rounded-pill bg-surface-sunken"
                        >
                            <div
                                className="h-full rounded-pill"
                                style={{
                                    width: `${width}%`,
                                    backgroundColor: color,
                                }}
                            />
                        </div>
                        {item.hint ? (
                            <p className="text-sm text-ink-muted">
                                {item.hint}
                            </p>
                        ) : null}
                    </li>
                );
            })}
        </List>
    );
}
