import { Minus, TrendingDown, TrendingUp } from 'lucide-react';
import type { ReactNode } from 'react';
import { CountUp } from '@/components/motion/CountUp';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDecimal, formatNumber } from '@/lib/format';
import type { AnalyticsKpi } from '@/types/analytics';

export type KpiCardProps = {
    label: string;
    icon: ReactNode;
    kpi: AnalyticsKpi;
    /** Days in the compared period, for the "vs previous N days" caption. */
    range: number;
};

/**
 * One headline number with its change against the previous equal period.
 * The trend is written out ("up 12.5%") and drawn with an arrow, so it never
 * relies on colour. Up/down is not judged good or bad: more reports is not a win.
 */
export function KpiCard({ label, icon, kpi, range }: KpiCardProps) {
    const t = useT();
    const { locale } = useLocale();

    let trend: ReactNode;
    let trendText: string;

    if (kpi.change === null) {
        const isNew = kpi.current > 0;
        trendText = isNew
            ? t('analytics.kpi.new')
            : t('analytics.kpi.noPrevious');
        trend = (
            <>
                <Minus aria-hidden="true" className="size-4 shrink-0" />
                <span>{trendText}</span>
            </>
        );
    } else if (kpi.change === 0) {
        trendText = t('analytics.kpi.flat');
        trend = (
            <>
                <Minus aria-hidden="true" className="size-4 shrink-0" />
                <span>{trendText}</span>
            </>
        );
    } else {
        const up = kpi.change > 0;
        const amount = formatDecimal(Math.abs(kpi.change), locale, 1);
        trendText = t(up ? 'analytics.kpi.up' : 'analytics.kpi.down', {
            percent: amount,
        });
        const Icon = up ? TrendingUp : TrendingDown;
        trend = (
            <>
                <Icon aria-hidden="true" className="size-4 shrink-0" />
                <span>{trendText}</span>
            </>
        );
    }

    return (
        <div className="flex h-full flex-col gap-1 rounded-card border border-line bg-surface p-4 shadow-card">
            <div className="flex items-center gap-2 text-sm font-medium text-ink-muted">
                <span
                    aria-hidden="true"
                    className="flex size-8 shrink-0 items-center justify-center rounded-control bg-brand-50 text-brand-700 [&>svg]:size-5"
                >
                    {icon}
                </span>
                <span className="min-w-0">{label}</span>
            </div>
            <p className="text-3xl font-bold text-ink">
                <CountUp value={kpi.current} />
            </p>
            <p className="flex items-center gap-1 text-sm font-medium text-ink">
                {trend}
            </p>
            <p className="text-xs text-ink-muted">
                {t('analytics.kpi.previous', {
                    value: formatNumber(kpi.previous, locale),
                    days: formatNumber(range, locale),
                })}
            </p>
        </div>
    );
}
