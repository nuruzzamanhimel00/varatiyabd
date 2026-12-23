import { usePage } from '@inertiajs/react';
import { CalendarClock } from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { Alert } from '@/components/ui/Alert';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { Skeleton } from '@/components/ui/Skeleton';
import {
    formatVisitDate,
    formatVisitTime,
} from '@/components/visits/visitFormat';
import { VisitStatusBadge } from '@/components/visits/VisitStatusBadge';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminLayout } from '@/layouts';
import { index } from '@/routes/admin/visits';
import type { PaginatedData } from '@/types/engagement';
import type { PageProps } from '@/types/shared';
import type { AdminVisitRow, VisitStatus } from '@/types/visits';

type Props = PageProps<{
    visits: PaginatedData<AdminVisitRow>;
    filters: { status: VisitStatus | 'all' };
    statuses: VisitStatus[];
    counts: Record<VisitStatus, number>;
}>;

type StatusTab = {
    id: VisitStatus | 'all';
    label: string;
    count?: number;
};

export default function AdminVisitsIndex() {
    const t = useT();
    const { locale } = useLocale();
    const loading = usePageLoading();
    const { visits, filters, statuses, counts, errors } = usePage<
        Props & { errors: Record<string, string> }
    >().props;

    const statusTabs: StatusTab[] = [
        {
            id: 'all',
            label: t('visits.admin.filter.all'),
            count: Object.values(counts).reduce((sum, count) => sum + count, 0),
        },
        ...statuses.map((status): StatusTab => ({
            id: status,
            label: t(`visits.status.${status}`),
            count: counts[status],
        })),
    ];

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-3">
                {[0, 1, 2, 3].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-24 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (visits.data.length === 0) {
        content = (
            <EmptyState
                icon={<CalendarClock />}
                title={t('visits.admin.empty.title')}
                description={t('visits.admin.empty.body')}
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {visits.data.map((visit) => (
                        <li
                            key={visit.id}
                            className="flex flex-col gap-3 rounded-card border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div className="min-w-0 space-y-1">
                                <p className="text-lg font-semibold break-words text-ink">
                                    {visit.property.title}
                                </p>
                                <p className="text-base text-ink">
                                    {t('visits.admin.parties', {
                                        buyer: visit.buyer_name,
                                        seller: visit.seller_name,
                                    })}
                                </p>
                                <p className="text-sm text-ink-muted">
                                    {formatVisitDate(
                                        visit.preferred_date,
                                        locale,
                                    )}
                                    {', '}
                                    {formatVisitTime(
                                        visit.preferred_time,
                                        locale,
                                    )}
                                </p>
                                {visit.suggested_date &&
                                visit.suggested_time ? (
                                    <p className="text-sm text-ink-muted">
                                        {t('visits.admin.suggested', {
                                            when: `${formatVisitDate(visit.suggested_date, locale)}, ${formatVisitTime(visit.suggested_time, locale)}`,
                                        })}
                                    </p>
                                ) : null}
                            </div>
                            <div className="shrink-0">
                                <VisitStatusBadge status={visit.status} />
                            </div>
                        </li>
                    ))}
                </ul>
                <Pagination
                    links={visits.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('visits.admin.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('visits.admin.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('visits.admin.subtitle')}
                </p>

                <nav
                    aria-label={t('visits.admin.filter.label')}
                    className="mt-6 flex flex-wrap gap-1 border-b border-line"
                >
                    {statusTabs.map((item) => (
                        <AppLink
                            key={item.id}
                            href={index.url({ query: { status: item.id } })}
                            aria-current={
                                filters.status === item.id ? 'page' : undefined
                            }
                            className={cn(
                                '-mb-px inline-flex min-h-11 items-center gap-2 border-b-2 px-4 text-base font-medium transition-colors',
                                filters.status === item.id
                                    ? 'border-brand-600 text-brand-800'
                                    : 'border-transparent text-ink-muted hover:text-ink',
                            )}
                        >
                            {item.label}
                            {item.count !== undefined ? (
                                <span className="rounded-pill bg-surface-sunken px-2 text-sm tabular-nums">
                                    {localizeDigits(item.count, locale)}
                                </span>
                            ) : null}
                        </AppLink>
                    ))}
                </nav>

                {errors.status ? (
                    <Alert tone="danger" className="mt-4">
                        {t('visits.admin.error')}
                    </Alert>
                ) : null}

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>
        </>
    );
}

AdminVisitsIndex.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
