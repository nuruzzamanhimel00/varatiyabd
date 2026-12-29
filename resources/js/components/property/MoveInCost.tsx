import { useId, useState } from 'react';
import type { CSSProperties } from 'react';
import { useGlide } from '@/hooks/useGlide';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatTaka } from '@/lib/format';
import { rentalCost } from '@/lib/home';
import { cn } from '@/lib/utils';
import type { PropertyDetail } from '@/types/discovery';

const MAX_MONTHS = 24;

/** Paid once when moving in, and paid every month; each has its own colour in the stack. */
const PARTS = [
    { key: 'advance_rent', once: true, color: 'bg-paint-sky-deep' },
    { key: 'security_deposit', once: true, color: 'bg-paint-rose-deep' },
    { key: 'monthly_rent', once: false, color: 'bg-brand-600' },
    { key: 'service_charge', once: false, color: 'bg-accent-500' },
    { key: 'utility_bill', once: false, color: 'bg-paint-brick' },
    { key: 'other_charges', once: false, color: 'bg-ink-subtle' },
] as const;

/**
 * What the listing costs on the first day and over a stay of the visitor's choice. The bar
 * shows how the total is made up and shifts as the months change; all amounts are the owner's.
 */
export function MoveInCost({ property }: { property: PropertyDetail }) {
    const t = useT();
    const { locale } = useLocale();
    const id = useId();
    const [months, setMonths] = useState(12);
    const parts = PARTS.map((part) => ({
        ...part,
        amount: property[part.key] ?? 0,
    })).filter(({ amount }) => amount > 0);
    const sum = (once: boolean) =>
        parts
            .filter((part) => part.once === once)
            .reduce((total, { amount }) => total + amount, 0);
    const { first, total } = rentalCost(sum(true), sum(false), months);
    const shownTotal = useGlide(total);
    const stay = t('discovery.cost.months', { count: months });

    return (
        <section
            aria-labelledby={`${id}-title`}
            className="mt-6 rounded-card bg-brand-50 p-4 sm:p-6"
        >
            <h3 id={`${id}-title`} className="text-lg font-semibold text-ink">
                {t('discovery.cost.title')}
            </h3>
            <p className="mt-3 flex flex-wrap items-baseline justify-between gap-x-4 text-base text-ink">
                {t('discovery.cost.first')}
                <strong className="text-2xl font-bold tabular-nums">
                    {formatTaka(first, locale)}
                </strong>
            </p>
            <label
                htmlFor={`${id}-months`}
                className="mt-4 block text-base text-ink"
            >
                {t('discovery.cost.stay')}{' '}
                <strong className="font-semibold">{stay}</strong>
            </label>
            <input
                id={`${id}-months`}
                type="range"
                min={1}
                max={MAX_MONTHS}
                value={months}
                onChange={(event) => setMonths(Number(event.target.value))}
                aria-valuetext={`${stay}, ${formatTaka(total, locale)}`}
                className="budget-range rounded-control"
                style={
                    {
                        '--filled': `${((months - 1) / (MAX_MONTHS - 1)) * 100}%`,
                        '--range-rest': 'var(--color-brand-200)',
                    } as CSSProperties
                }
            />
            <p className="flex flex-wrap items-baseline justify-between gap-x-4 text-base text-ink">
                {t('discovery.cost.total', { stay })}
                <strong
                    aria-hidden="true"
                    className="text-2xl font-bold text-brand-700 tabular-nums"
                >
                    {formatTaka(shownTotal, locale)}
                </strong>
                <span className="sr-only">{formatTaka(total, locale)}</span>
            </p>
            <div
                aria-hidden="true"
                className="mt-3 flex h-8 overflow-hidden rounded-control"
            >
                {parts.map(({ key, once, amount, color }) => (
                    <span
                        key={key}
                        className={cn(
                            'border-r-2 border-brand-50 transition-[flex-grow] duration-300 ease-standard last:border-r-0',
                            color,
                        )}
                        style={{
                            flex: `${amount * (once ? 1 : months)} 1 0`,
                        }}
                    />
                ))}
            </div>
            <ul className="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-ink">
                {parts.map(({ key, once, color }) => (
                    <li key={key} className="flex items-center gap-2">
                        <span
                            aria-hidden="true"
                            className={cn('size-3 rounded-full', color)}
                        />
                        {t(`discovery.money.${key}`)}{' '}
                        {t(
                            once
                                ? 'discovery.cost.once'
                                : 'discovery.cost.monthly',
                        )}
                    </li>
                ))}
            </ul>
            <p className="mt-3 text-sm text-ink-muted">
                {t('discovery.cost.note')}
            </p>
        </section>
    );
}
