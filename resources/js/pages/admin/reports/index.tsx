import { router, usePage } from '@inertiajs/react';
import { Flag } from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { ReportStatusBadge } from '@/components/engagement/ReportStatusBadge';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { Alert } from '@/components/ui/Alert';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { Select } from '@/components/ui/Select';
import { Skeleton } from '@/components/ui/Skeleton';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate, localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminLayout } from '@/layouts';
import { index, show } from '@/routes/admin/reports';
import type {
    PaginatedData,
    ReportListRow,
    ReportReason,
    ReportStatus,
} from '@/types/engagement';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    reports: PaginatedData<ReportListRow>;
    filters: { status: ReportStatus | 'all'; reason: ReportReason | null };
    counts: Record<ReportStatus, number>;
    reasons: ReportReason[];
    statuses: ReportStatus[];
}>;

type StatusTab = {
    id: ReportStatus | 'all';
    label: string;
    count?: number;
};

export default function ReportsIndex() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { reports, filters, counts, reasons, statuses, errors } = usePage<
        Props & { errors: Record<string, string> }
    >().props;

    const changeReason = (reason: string) => {
        router.get(
            localize(
                index.url({
                    query: {
                        status: filters.status,
                        ...(reason ? { reason } : {}),
                    },
                }),
            ),
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    const statusTabs: StatusTab[] = [
        ...statuses.map((status): StatusTab => ({
            id: status,
            label: t(`engagement.report.status.${status}`),
            count: counts[status],
        })),
        {
            id: 'all',
            label: t('engagement.adminReports.filter.allStatuses'),
        },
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
    } else if (reports.data.length === 0) {
        content = (
            <EmptyState
                icon={<Flag />}
                title={t('engagement.adminReports.empty.title')}
                description={t('engagement.adminReports.empty.body')}
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {reports.data.map((report) => (
                        <li
                            key={report.id}
                            className="flex flex-col gap-3 rounded-card border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div className="min-w-0 space-y-1">
                                <p className="text-lg font-semibold text-ink">
                                    {report.property.title}
                                </p>
                                <p className="text-base text-ink">
                                    {t(
                                        `engagement.report.reason.${report.reason}`,
                                    )}
                                </p>
                                {report.details ? (
                                    <p className="text-sm break-words text-ink-muted">
                                        {report.details}
                                    </p>
                                ) : null}
                                <p className="text-sm text-ink-subtle">
                                    {report.reporter_name}
                                    {report.created_at
                                        ? ` · ${formatDate(report.created_at, locale)}`
                                        : ''}
                                </p>
                            </div>
                            <div className="flex shrink-0 items-center gap-3">
                                <ReportStatusBadge status={report.status} />
                                <ButtonLink
                                    href={show.url(report.id)}
                                    size="sm"
                                    variant="outline"
                                    aria-label={`${t('engagement.adminReports.review')}: ${report.property.title}`}
                                >
                                    {t('engagement.adminReports.review')}
                                </ButtonLink>
                            </div>
                        </li>
                    ))}
                </ul>
                <Pagination
                    links={reports.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('engagement.adminReports.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('engagement.adminReports.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('engagement.adminReports.subtitle')}
                </p>

                <nav
                    aria-label={t('engagement.adminReports.filter.status')}
                    className="mt-6 flex flex-wrap gap-1 border-b border-line"
                >
                    {statusTabs.map((item) => (
                        <AppLink
                            key={item.id}
                            href={index.url({
                                query: {
                                    status: item.id,
                                    ...(filters.reason
                                        ? { reason: filters.reason }
                                        : {}),
                                },
                            })}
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

                <div className="mt-4 max-w-xs">
                    <label
                        htmlFor="report-reason-filter"
                        className="mb-1 block text-sm font-medium text-ink"
                    >
                        {t('engagement.adminReports.filter.reason')}
                    </label>
                    <Select
                        id="report-reason-filter"
                        value={filters.reason ?? ''}
                        onChange={(event) => changeReason(event.target.value)}
                    >
                        <option value="">
                            {t('engagement.adminReports.filter.allReasons')}
                        </option>
                        {reasons.map((reason) => (
                            <option key={reason} value={reason}>
                                {t(`engagement.report.reason.${reason}`)}
                            </option>
                        ))}
                    </Select>
                </div>

                {errors.status || errors.reason ? (
                    <Alert tone="danger" className="mt-4">
                        {t('engagement.adminReports.error')}
                    </Alert>
                ) : null}

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>
        </>
    );
}

ReportsIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
