import { Deferred, router, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Building2,
    CalendarCheck,
    CircleCheck,
    Eye,
    Flag,
    LifeBuoy,
    MessageSquare,
    UserPlus,
} from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { BarList } from '@/components/analytics/BarList';
import type { BarListItem } from '@/components/analytics/BarList';
import { KpiCard } from '@/components/analytics/KpiCard';
import { RangeSelector } from '@/components/analytics/RangeSelector';
import { TimeSeriesChart } from '@/components/analytics/TimeSeriesChart';
import { SectionCard } from '@/components/dashboard/SectionCard';
import { PageTitle } from '@/components/PageTitle';
import { Alert, EmptyState, Skeleton } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { formatDay } from '@/lib/chart';
import { formatDecimal, formatNumber } from '@/lib/format';
import { localizedHref } from '@/lib/locale';
import { index } from '@/routes/admin/analytics';
import { show as propertyShow } from '@/routes/admin/properties';
import type {
    AnalyticsData,
    AnalyticsKpiKey,
    AnalyticsLocation,
    AnalyticsRange,
    AnalyticsSeriesKey,
} from '@/types/analytics';
import type { Locale, PageProps } from '@/types/shared';

type Props = PageProps<{
    range: AnalyticsRange;
    ranges: AnalyticsRange[];
    analytics?: AnalyticsData;
}>;

/** Hues from the validated chart palette; each holds 3:1 against white. */
const COLORS = {
    blue: '#257de0',
    violet: '#6a4ce2',
    green: '#008a17',
    orange: '#c2410c',
} as const;

const KPI_ITEMS: { key: AnalyticsKpiKey; icon: ReactNode }[] = [
    { key: 'users', icon: <UserPlus /> },
    { key: 'listings', icon: <Building2 /> },
    { key: 'approved', icon: <CircleCheck /> },
    { key: 'views', icon: <Eye /> },
    { key: 'inquiries', icon: <MessageSquare /> },
    { key: 'visits', icon: <CalendarCheck /> },
    { key: 'tickets', icon: <LifeBuoy /> },
    { key: 'reports', icon: <Flag /> },
];

const SERIES_ITEMS: { key: AnalyticsSeriesKey; color: string }[] = [
    { key: 'views', color: COLORS.blue },
    { key: 'inquiries', color: COLORS.violet },
    { key: 'listings', color: COLORS.green },
    { key: 'users', color: COLORS.orange },
];

function locationLabel(location: AnalyticsLocation, locale: Locale): string {
    const district =
        locale === 'bn' ? location.district_bn : location.district_en;
    const upazila = locale === 'bn' ? location.upazila_bn : location.upazila_en;

    return upazila ? `${upazila}, ${district}` : district;
}

function AnalyticsSkeleton() {
    return (
        <div aria-hidden="true" className="space-y-6">
            <ul className="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                {Array.from({ length: 8 }, (_, i) => (
                    <li key={i}>
                        <Skeleton className="h-36 w-full rounded-card" />
                    </li>
                ))}
            </ul>
            <div className="grid gap-6 lg:grid-cols-2">
                {Array.from({ length: 4 }, (_, i) => (
                    <Skeleton key={i} className="h-72 w-full rounded-card" />
                ))}
            </div>
            <div className="grid gap-6 lg:grid-cols-2">
                {Array.from({ length: 2 }, (_, i) => (
                    <Skeleton key={i} className="h-64 w-full rounded-card" />
                ))}
            </div>
        </div>
    );
}

function isEmpty(data: AnalyticsData): boolean {
    const noActivity = Object.values(data.kpis).every(
        (kpi) => kpi.current === 0 && kpi.previous === 0,
    );

    return (
        noActivity && Object.values(data.statuses).every((count) => count === 0)
    );
}

function AnalyticsBody({ data }: { data: AnalyticsData }) {
    const t = useT();
    const { locale } = useLocale();
    const n = (value: number) => formatNumber(value, locale);

    if (isEmpty(data)) {
        return (
            <EmptyState
                icon={<BarChart3 />}
                title={t('analytics.empty.title')}
                description={t('analytics.empty.body')}
            />
        );
    }

    const funnelItems: BarListItem[] = data.funnel.map((step, position) => {
        const previous = position === 0 ? null : data.funnel[position - 1];
        const rate =
            previous && previous.count > 0
                ? t('analytics.funnel.rate', {
                      percent: formatDecimal(
                          (step.count / previous.count) * 100,
                          locale,
                          1,
                      ),
                      step: t(`analytics.funnel.${previous.key}`),
                  })
                : null;

        return {
            key: step.key,
            label: t(`analytics.funnel.${step.key}`),
            value: step.count,
            hint: rate ?? undefined,
        };
    });

    const statusItems: BarListItem[] = Object.entries(data.statuses)
        .filter(([, count]) => count > 0)
        .sort((a, b) => b[1] - a[1])
        .map(([status, count]) => ({
            key: status,
            label: t(`analytics.status.${status}`),
            value: count,
        }));

    const propertyItems: BarListItem[] = data.top_properties.map((row) => ({
        key: String(row.id),
        label: row.title,
        value: row.views,
        href: propertyShow.url({ property: row.id }),
        hint: row.public ? undefined : t('analytics.top.notPublic'),
    }));

    const locationItems = (rows: AnalyticsLocation[]): BarListItem[] =>
        rows.map((row, position) => ({
            key: `${position}-${row.district_en}-${row.upazila_en ?? ''}`,
            label: locationLabel(row, locale),
            value: row.total,
        }));

    const categoryItems: BarListItem[] = data.categories.map((row) => ({
        key: row.name_en,
        label: locale === 'bn' ? row.name_bn : row.name_en,
        value: row.total,
    }));

    return (
        <div className="space-y-8">
            <section aria-labelledby="analytics-kpis" className="space-y-3">
                <h2 id="analytics-kpis" className="text-xl font-bold text-ink">
                    {t('analytics.kpi.title')}
                </h2>
                <ul className="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                    {KPI_ITEMS.map(({ key, icon }) => (
                        <li key={key}>
                            <KpiCard
                                label={t(`analytics.kpi.${key}`)}
                                icon={icon}
                                kpi={data.kpis[key]}
                                range={data.range}
                            />
                        </li>
                    ))}
                </ul>
            </section>

            <section aria-labelledby="analytics-trends" className="space-y-3">
                <h2
                    id="analytics-trends"
                    className="text-xl font-bold text-ink"
                >
                    {t('analytics.trends.title')}
                </h2>
                <p className="text-sm text-ink-muted">
                    {t('analytics.trends.hint')}
                </p>
                <div className="grid gap-4 lg:grid-cols-2">
                    {SERIES_ITEMS.map(({ key, color }) => (
                        <div
                            key={key}
                            className="rounded-card border border-line bg-surface p-4 shadow-card sm:p-5"
                        >
                            <TimeSeriesChart
                                title={t(`analytics.series.${key}`)}
                                unit={t(`analytics.unit.${key}`)}
                                points={data.series[key]}
                                color={color}
                            />
                        </div>
                    ))}
                </div>
            </section>

            <div className="grid gap-6 lg:grid-cols-2">
                <SectionCard title={t('analytics.funnel.title')}>
                    <p className="mb-4 text-sm text-ink-muted">
                        {t('analytics.funnel.hint')}
                    </p>
                    <BarList
                        as="ol"
                        label={t('analytics.funnel.title')}
                        items={funnelItems}
                        color={COLORS.blue}
                        empty={t('analytics.noData')}
                    />
                </SectionCard>
                <SectionCard title={t('analytics.status.title')}>
                    <p className="mb-4 text-sm text-ink-muted">
                        {t('analytics.snapshot')}
                    </p>
                    <BarList
                        label={t('analytics.status.title')}
                        items={statusItems}
                        color={COLORS.green}
                        empty={t('analytics.noData')}
                    />
                </SectionCard>
            </div>

            <SectionCard title={t('analytics.top.title')}>
                <p className="mb-4 text-sm text-ink-muted">
                    {t('analytics.top.hint')}
                </p>
                <BarList
                    as="ol"
                    label={t('analytics.top.title')}
                    items={propertyItems}
                    color={COLORS.blue}
                    empty={t('analytics.noData')}
                />
            </SectionCard>

            <div className="grid gap-6 lg:grid-cols-3">
                <SectionCard title={t('analytics.locations.byListings')}>
                    <p className="mb-4 text-sm text-ink-muted">
                        {t('analytics.snapshot')}
                    </p>
                    <BarList
                        as="ol"
                        label={t('analytics.locations.byListings')}
                        items={locationItems(data.top_locations.listings)}
                        color={COLORS.green}
                        empty={t('analytics.noData')}
                    />
                </SectionCard>
                <SectionCard title={t('analytics.locations.byViews')}>
                    <p className="mb-4 text-sm text-ink-muted">
                        {t('analytics.inRange')}
                    </p>
                    <BarList
                        as="ol"
                        label={t('analytics.locations.byViews')}
                        items={locationItems(data.top_locations.views)}
                        color={COLORS.blue}
                        empty={t('analytics.noData')}
                    />
                </SectionCard>
                <SectionCard title={t('analytics.categories.title')}>
                    <p className="mb-4 text-sm text-ink-muted">
                        {t('analytics.snapshot')}
                    </p>
                    <BarList
                        as="ol"
                        label={t('analytics.categories.title')}
                        items={categoryItems}
                        color={COLORS.violet}
                        empty={t('analytics.noData')}
                    />
                </SectionCard>
            </div>

            <p className="text-sm text-ink-muted">
                {t('analytics.footer', {
                    from: formatDay(data.from, locale, true),
                    to: formatDay(data.to, locale, true),
                    count: n(data.range),
                })}
            </p>
        </div>
    );
}

function AnalyticsPanel() {
    const { analytics } = usePage<Props>().props;

    return analytics ? <AnalyticsBody data={analytics} /> : null;
}

export default function AdminAnalytics() {
    const t = useT();
    const { locale } = useLocale();
    const { range, ranges } = usePage<Props>().props;
    const [loading, setLoading] = useState(false);

    function changeRange(next: AnalyticsRange): void {
        router.get(
            localizedHref(index.url(), locale),
            { range: next },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['range', 'analytics'],
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    }

    return (
        <div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
            <PageTitle title={t('analytics.title')} />

            <header className="flex flex-wrap items-end justify-between gap-4">
                <div className="space-y-1">
                    <h1 className="text-2xl font-bold text-ink">
                        {t('analytics.title')}
                    </h1>
                    <p className="text-base text-ink-muted">
                        {t('analytics.subtitle')}
                    </p>
                </div>
                <RangeSelector
                    value={range}
                    options={ranges}
                    onChange={changeRange}
                    disabled={loading}
                />
            </header>

            <div
                aria-busy={loading}
                className={
                    loading ? 'opacity-60 transition-opacity' : undefined
                }
            >
                <span className="sr-only" role="status">
                    {loading ? t('analytics.loading') : ''}
                </span>
                <Deferred
                    data="analytics"
                    fallback={<AnalyticsSkeleton />}
                    rescue={<Alert tone="danger">{t('analytics.error')}</Alert>}
                >
                    <AnalyticsPanel />
                </Deferred>
            </div>
        </div>
    );
}

AdminAnalytics.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
