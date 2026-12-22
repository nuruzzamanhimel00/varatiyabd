import { Deferred, usePage } from '@inertiajs/react';
import {
    Building2,
    Eye,
    Heart,
    MessageSquare,
    Plus,
    Clock,
} from 'lucide-react';
import { useId } from 'react';
import { Alert, ButtonLink, EmptyState } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { create, index } from '@/routes/seller/properties';
import { index as inquiriesIndex } from '@/routes/inquiries';
import type { SellerOverview, SellerStatsData } from '@/types/dashboard';
import { AttentionList } from './AttentionList';
import { RowsSkeleton, StatCardsSkeleton } from './DashboardSkeletons';
import { InquiryList } from './InquiryList';
import { SectionCard } from './SectionCard';
import { StatCard } from './StatCard';
import { StatusCountGrid } from './StatusCountGrid';

function StatsPanel() {
    const t = useT();
    const { locale } = useLocale();
    const { seller_stats: stats } = usePage<{
        seller_stats?: SellerStatsData;
    }>().props;

    if (!stats) {
        return null;
    }

    const n = (value: number) => formatNumber(value, locale);
    const last30 = (value: number) =>
        t('dashboard.stats.last30', { count: n(value) });

    return (
        <div className="space-y-6">
            <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                <li>
                    <StatCard
                        label={t('dashboard.stats.views')}
                        value={n(stats.totals.views)}
                        hint={last30(stats.last_30_days.views)}
                        icon={<Eye />}
                    />
                </li>
                <li>
                    <StatCard
                        label={t('dashboard.stats.inquiries')}
                        value={n(stats.totals.inquiries)}
                        hint={last30(stats.last_30_days.inquiries)}
                        icon={<MessageSquare />}
                        href={inquiriesIndex.url({
                            query: { tab: 'received' },
                        })}
                    />
                </li>
                <li>
                    <StatCard
                        label={t('dashboard.stats.favourites')}
                        value={n(stats.totals.favourites)}
                        hint={last30(stats.last_30_days.favourites)}
                        icon={<Heart />}
                    />
                </li>
                <li>
                    <StatCard
                        label={t('dashboard.stats.active')}
                        value={n(stats.totals.active_listings)}
                        icon={<Building2 />}
                        href={index.url({ query: { status: 'approved' } })}
                    />
                </li>
                <li>
                    <StatCard
                        label={t('dashboard.stats.pending')}
                        value={n(stats.totals.pending_listings)}
                        icon={<Clock />}
                        href={index.url({ query: { status: 'pending' } })}
                    />
                </li>
            </ul>

            <SectionCard title={t('dashboard.stats.top.title')}>
                {stats.top_properties.length === 0 ||
                stats.top_properties.every((item) => item.views === 0) ? (
                    <p className="text-base text-ink-muted">
                        {t('dashboard.stats.top.empty')}
                    </p>
                ) : (
                    <ol className="space-y-3">
                        {stats.top_properties.map((item) => (
                            <li
                                key={item.id}
                                className="flex flex-col gap-0.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
                            >
                                <span
                                    className="line-clamp-2 min-w-0 text-base font-semibold text-ink"
                                    title={item.title}
                                >
                                    {item.title}
                                </span>
                                <span className="text-sm text-ink-muted">
                                    {t('dashboard.stats.top.meta', {
                                        views: n(item.views),
                                        inquiries: n(item.inquiries),
                                        favourites: n(item.favourites),
                                    })}
                                </span>
                            </li>
                        ))}
                    </ol>
                )}
            </SectionCard>
        </div>
    );
}

export type SellerSectionProps = {
    overview: SellerOverview;
};

/** Seller half of the dashboard: onboarding or numbers, status, attention, inbox. */
export function SellerSection({ overview }: SellerSectionProps) {
    const t = useT();
    const headingId = useId();
    const isNew = overview.total_listings === 0;

    return (
        <section aria-labelledby={headingId} className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 id={headingId} className="text-xl font-bold text-ink">
                    {t('dashboard.seller.heading')}
                </h2>
                <div className="flex flex-wrap gap-3">
                    <ButtonLink
                        href={create.url()}
                        leadingIcon={
                            <Plus aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('dashboard.seller.postProperty')}
                    </ButtonLink>
                    <ButtonLink href={index.url()} variant="outline">
                        {t('dashboard.seller.myListings')}
                    </ButtonLink>
                </div>
            </div>

            {isNew ? (
                <EmptyState
                    icon={<Building2 />}
                    title={t('dashboard.seller.onboarding.title')}
                    description={t('dashboard.seller.onboarding.body')}
                    headingAs="h3"
                    action={
                        <ButtonLink
                            href={create.url()}
                            leadingIcon={
                                <Plus aria-hidden="true" className="size-5" />
                            }
                        >
                            {t('dashboard.seller.postProperty')}
                        </ButtonLink>
                    }
                />
            ) : (
                <>
                    <Deferred
                        data="seller_stats"
                        fallback={
                            <div aria-busy="true" className="space-y-6">
                                <span className="sr-only" role="status">
                                    {t('dashboard.stats.loading')}
                                </span>
                                <StatCardsSkeleton />
                                <RowsSkeleton rows={3} />
                            </div>
                        }
                        rescue={
                            <Alert tone="danger">
                                {t('dashboard.stats.error')}
                            </Alert>
                        }
                    >
                        <StatsPanel />
                    </Deferred>

                    <div className="grid gap-6 lg:grid-cols-2">
                        <SectionCard title={t('dashboard.attention.title')}>
                            <AttentionList
                                items={overview.attention.items}
                                total={overview.attention.total}
                            />
                        </SectionCard>
                        <SectionCard
                            title={t('dashboard.listings.title')}
                            action={{
                                href: index.url(),
                                label: t('common.viewAll'),
                            }}
                        >
                            <StatusCountGrid
                                counts={overview.status_counts}
                                hrefFor={(status) =>
                                    index.url({ query: { status } })
                                }
                                linkLabelKey="dashboard.listings.filter"
                                highlight={['rejected', 'changes_requested']}
                            />
                        </SectionCard>
                    </div>
                </>
            )}

            <SectionCard
                title={t('dashboard.inquiries.received.title')}
                action={{
                    href: inquiriesIndex.url({ query: { tab: 'received' } }),
                    label:
                        overview.inquiries.new > 0
                            ? t('dashboard.inquiries.received.new', {
                                  count: overview.inquiries.new,
                              })
                            : t('common.viewAll'),
                }}
            >
                <InquiryList
                    inquiries={overview.inquiries.recent}
                    href={inquiriesIndex.url({ query: { tab: 'received' } })}
                    counterpartLabel={(name) =>
                        t('dashboard.inquiries.received.from', { name })
                    }
                    emptyTitle={t('dashboard.inquiries.received.empty')}
                />
            </SectionCard>
        </section>
    );
}
