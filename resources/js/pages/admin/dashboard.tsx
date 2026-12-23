import { Deferred, usePage } from '@inertiajs/react';
import {
    Building2,
    CalendarCheck,
    Flag,
    LifeBuoy,
    Mail,
    MessageSquare,
    UserPlus,
    UsersRound,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { ActivityFeed } from '@/components/dashboard/ActivityFeed';
import { RowsSkeleton } from '@/components/dashboard/DashboardSkeletons';
import { SectionCard } from '@/components/dashboard/SectionCard';
import { StatCard } from '@/components/dashboard/StatCard';
import { StatusCountGrid } from '@/components/dashboard/StatusCountGrid';
import { PageTitle } from '@/components/PageTitle';
import { Alert } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { formatNumber } from '@/lib/format';
import { index as contactMessagesIndex } from '@/routes/admin/contact-messages';
import { index as propertiesIndex } from '@/routes/admin/properties';
import { index as reportsIndex } from '@/routes/admin/reports';
import { index as supportIndex } from '@/routes/admin/support';
import { index as usersIndex } from '@/routes/admin/users';
import { index as visitsIndex } from '@/routes/admin/visits';
import type { ActivityEntry, AdminStatsData } from '@/types/dashboard';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    stats: AdminStatsData;
    activity?: ActivityEntry[];
}>;

function ActivityPanel() {
    const { activity } = usePage<Props>().props;

    return <ActivityFeed entries={activity ?? []} />;
}

export default function AdminDashboard() {
    const t = useT();
    const { locale } = useLocale();
    const { stats } = usePage<Props>().props;
    const n = (value: number) => formatNumber(value, locale);

    const pendingUsers = stats.users.by_status.pending ?? 0;
    const pendingProperties = stats.properties.by_status.pending ?? 0;

    return (
        <div className="mx-auto max-w-7xl space-y-8 p-4 sm:p-6 lg:p-8">
            <PageTitle title={t('admin.dashboard.title')} />

            <header className="space-y-1">
                <h1 className="text-2xl font-bold text-ink">
                    {t('admin.dashboard.title')}
                </h1>
                <p className="text-base text-ink-muted">
                    {t('admin.dashboard.subtitle')}
                </p>
            </header>

            <section aria-labelledby="admin-attention" className="space-y-3">
                <h2 id="admin-attention" className="text-xl font-bold text-ink">
                    {t('admin.dashboard.attention.title')}
                </h2>
                <ul className="grid gap-4 md:grid-cols-3">
                    <li>
                        <StatCard
                            label={t('admin.dashboard.attention.users')}
                            value={n(pendingUsers)}
                            hint={
                                pendingUsers === 0
                                    ? t('admin.dashboard.attention.clear')
                                    : t('admin.dashboard.attention.review')
                            }
                            icon={<UsersRound />}
                            tone={pendingUsers > 0 ? 'attention' : 'default'}
                            href={usersIndex.url({
                                query: { status: 'pending' },
                            })}
                        />
                    </li>
                    <li>
                        <StatCard
                            label={t('admin.dashboard.attention.properties')}
                            value={n(pendingProperties)}
                            hint={
                                pendingProperties === 0
                                    ? t('admin.dashboard.attention.clear')
                                    : t('admin.dashboard.attention.review')
                            }
                            icon={<Building2 />}
                            tone={
                                pendingProperties > 0 ? 'attention' : 'default'
                            }
                            href={propertiesIndex.url({
                                query: { status: 'pending' },
                            })}
                        />
                    </li>
                    <li>
                        <StatCard
                            label={t('admin.dashboard.attention.reports')}
                            value={n(stats.reports.open)}
                            hint={
                                stats.reports.open === 0
                                    ? t('admin.dashboard.attention.clear')
                                    : t('admin.dashboard.attention.review')
                            }
                            icon={<Flag />}
                            tone={
                                stats.reports.open > 0 ? 'attention' : 'default'
                            }
                            href={reportsIndex.url({
                                query: { status: 'open' },
                            })}
                        />
                    </li>
                    <li>
                        <StatCard
                            label={t('admin.dashboard.attention.tickets')}
                            value={n(stats.support.open_tickets)}
                            hint={
                                stats.support.open_tickets === 0
                                    ? t('admin.dashboard.attention.clear')
                                    : t('admin.dashboard.attention.review')
                            }
                            icon={<LifeBuoy />}
                            tone={
                                stats.support.open_tickets > 0
                                    ? 'attention'
                                    : 'default'
                            }
                            href={supportIndex.url({
                                query: { status: 'open' },
                            })}
                        />
                    </li>
                    <li>
                        <StatCard
                            label={t('admin.dashboard.attention.messages')}
                            value={n(stats.support.new_messages)}
                            hint={
                                stats.support.new_messages === 0
                                    ? t('admin.dashboard.attention.clear')
                                    : t('admin.dashboard.attention.review')
                            }
                            icon={<Mail />}
                            tone={
                                stats.support.new_messages > 0
                                    ? 'attention'
                                    : 'default'
                            }
                            href={contactMessagesIndex.url({
                                query: { status: 'new' },
                            })}
                        />
                    </li>
                    <li>
                        <StatCard
                            label={t('admin.dashboard.attention.visits')}
                            value={n(stats.support.pending_visits)}
                            hint={
                                stats.support.pending_visits === 0
                                    ? t('admin.dashboard.attention.clear')
                                    : t('admin.dashboard.attention.review')
                            }
                            icon={<CalendarCheck />}
                            tone={
                                stats.support.pending_visits > 0
                                    ? 'attention'
                                    : 'default'
                            }
                            href={visitsIndex.url({
                                query: { status: 'pending' },
                            })}
                        />
                    </li>
                </ul>
            </section>

            <section aria-labelledby="admin-recent" className="space-y-3">
                <h2 id="admin-recent" className="text-xl font-bold text-ink">
                    {t('admin.dashboard.recent.title')}
                </h2>
                <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <li>
                        <StatCard
                            label={t('admin.dashboard.recent.users')}
                            value={n(stats.users.new_7d)}
                            icon={<UserPlus />}
                        />
                    </li>
                    <li>
                        <StatCard
                            label={t('admin.dashboard.recent.properties')}
                            value={n(stats.properties.new_7d)}
                            icon={<Building2 />}
                        />
                    </li>
                    <li>
                        <StatCard
                            label={t('admin.dashboard.recent.inquiries7')}
                            value={n(stats.inquiries.last_7d)}
                            hint={
                                t('admin.dashboard.recent.inquiries30') +
                                ': ' +
                                n(stats.inquiries.last_30d)
                            }
                            icon={<MessageSquare />}
                        />
                    </li>
                    <li>
                        <StatCard
                            label={t('admin.dashboard.recent.reportsReviewing')}
                            value={n(stats.reports.reviewing)}
                            icon={<Flag />}
                            href={reportsIndex.url({
                                query: { status: 'reviewing' },
                            })}
                        />
                    </li>
                </ul>
            </section>

            <div className="grid gap-6 lg:grid-cols-2">
                <SectionCard
                    title={t('admin.dashboard.users.title')}
                    action={{
                        href: usersIndex.url(),
                        label: t('common.viewAll'),
                    }}
                >
                    <p className="mb-3 text-sm text-ink-muted">
                        {t('admin.dashboard.users.total', {
                            count: stats.users.total,
                        })}
                    </p>
                    <StatusCountGrid
                        counts={stats.users.by_status}
                        hrefFor={(status) =>
                            usersIndex.url({ query: { status } })
                        }
                        linkLabelKey="admin.dashboard.status.filter"
                        highlight={['pending']}
                    />
                </SectionCard>
                <SectionCard
                    title={t('admin.dashboard.properties.title')}
                    action={{
                        href: propertiesIndex.url({ query: { status: 'all' } }),
                        label: t('common.viewAll'),
                    }}
                >
                    <p className="mb-3 text-sm text-ink-muted">
                        {t('admin.dashboard.properties.total', {
                            count: stats.properties.total,
                        })}
                    </p>
                    <StatusCountGrid
                        counts={stats.properties.by_status}
                        hrefFor={(status) =>
                            propertiesIndex.url({ query: { status } })
                        }
                        linkLabelKey="admin.dashboard.status.filter"
                        highlight={['pending']}
                    />
                </SectionCard>
            </div>

            <SectionCard title={t('admin.dashboard.activity.title')}>
                <Deferred
                    data="activity"
                    fallback={
                        <div aria-busy="true">
                            <span className="sr-only" role="status">
                                {t('admin.dashboard.activity.loading')}
                            </span>
                            <RowsSkeleton rows={5} />
                        </div>
                    }
                    rescue={
                        <Alert tone="danger">
                            {t('admin.dashboard.activity.error')}
                        </Alert>
                    }
                >
                    <ActivityPanel />
                </Deferred>
            </SectionCard>
        </div>
    );
}

AdminDashboard.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
