import { usePage } from '@inertiajs/react';
import { Flag } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { ModerationDialog } from '@/components/reviews/ModerationDialog';
import { ReviewModerationHeader } from '@/components/reviews/ReviewModerationHeader';
import { ReviewStatusBadge } from '@/components/reviews/ReviewStatusBadge';
import { StarRating } from '@/components/reviews/StarRating';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { Skeleton } from '@/components/ui/Skeleton';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate, localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminLayout } from '@/layouts';
import { dismiss, hide, index, warn } from '@/routes/admin/reviews/reports';
import type { Paginated } from '@/types/discovery';
import type { AdminReviewReportRow, ReviewReportStatus } from '@/types/reviews';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    reports: Paginated<AdminReviewReportRow>;
    filters: { status: ReviewReportStatus | 'all' };
    counts: Record<ReviewReportStatus, number>;
    statuses: ReviewReportStatus[];
    module_enabled: boolean;
}>;

type Action = 'dismiss' | 'hide' | 'warn';

export default function AdminReviewReports() {
    const t = useT();
    const { locale } = useLocale();
    const loading = usePageLoading();
    const { reports, filters, counts, statuses, module_enabled } =
        usePage<Props>().props;
    const [pending, setPending] = useState<{
        action: Action;
        id: number;
    } | null>(null);

    const urlFor = (action: Action, id: number) =>
        ({ dismiss, hide, warn })[action](id).url;

    const tabs: {
        id: ReviewReportStatus | 'all';
        label: string;
        count?: number;
    }[] = [
        ...statuses.map((status) => ({
            id: status,
            label: t(`reviews.admin.reportStatus.${status}`),
            count: counts[status],
        })),
        { id: 'all', label: t('reviews.admin.all') },
    ];

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-3">
                {[0, 1, 2].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-32 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (reports.data.length === 0) {
        content = (
            <EmptyState
                icon={<Flag />}
                title={t('reviews.admin.reportsEmpty.title')}
                description={t('reviews.admin.reportsEmpty.body')}
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {reports.data.map((report) => (
                        <li
                            key={report.id}
                            className="space-y-3 rounded-card border border-line bg-surface p-4 shadow-card"
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge
                                    tone={
                                        report.is_closed ? 'neutral' : 'warning'
                                    }
                                >
                                    {t(
                                        `reviews.admin.reportStatus.${report.status}`,
                                    )}
                                </Badge>
                                <span className="text-base font-medium text-ink">
                                    {t(
                                        `reviews.report.reasons.${report.reason}`,
                                    )}
                                </span>
                                <span className="text-sm text-ink-subtle">
                                    {report.reporter_name}
                                    {report.created_at
                                        ? ` · ${formatDate(report.created_at, locale)}`
                                        : ''}
                                </span>
                            </div>
                            {report.note ? (
                                <p className="text-sm break-words whitespace-pre-line text-ink-muted">
                                    {report.note}
                                </p>
                            ) : null}

                            <div className="space-y-2 rounded-card border border-line bg-surface-muted p-3">
                                <div className="flex flex-wrap items-center gap-2">
                                    <StarRating
                                        value={report.review.rating}
                                        size="sm"
                                    />
                                    <ReviewStatusBadge
                                        status={report.review.status}
                                    />
                                    <span className="text-sm text-ink-muted">
                                        {t('reviews.admin.byAbout', {
                                            reviewer:
                                                report.review.reviewer_name,
                                            seller: report.review.seller_name,
                                        })}
                                    </span>
                                </div>
                                {report.review.title ? (
                                    <p className="text-base font-semibold break-words text-ink">
                                        {report.review.title}
                                    </p>
                                ) : null}
                                <p className="text-base leading-7 break-words whitespace-pre-line text-ink">
                                    {report.review.body}
                                </p>
                            </div>

                            {report.is_closed ? (
                                <p className="text-sm text-ink-muted">
                                    {t('reviews.admin.handledBy', {
                                        name: report.handled_by ?? '',
                                    })}
                                    {report.resolution_note
                                        ? ` · ${report.resolution_note}`
                                        : ''}
                                </p>
                            ) : (
                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            setPending({
                                                action: 'dismiss',
                                                id: report.id,
                                            })
                                        }
                                    >
                                        {t('reviews.admin.dismiss')}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            setPending({
                                                action: 'warn',
                                                id: report.id,
                                            })
                                        }
                                    >
                                        {t('reviews.admin.warn')}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="danger"
                                        onClick={() =>
                                            setPending({
                                                action: 'hide',
                                                id: report.id,
                                            })
                                        }
                                    >
                                        {t('reviews.admin.hideReview')}
                                    </Button>
                                </div>
                            )}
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

    const openReports = counts.open ?? 0;

    return (
        <>
            <PageTitle title={t('reviews.admin.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <ReviewModerationHeader
                    current="reports"
                    moduleEnabled={module_enabled}
                    openReports={openReports}
                />

                <nav
                    aria-label={t('reviews.admin.filter.status')}
                    className="mt-4 flex flex-wrap gap-1 border-b border-line"
                >
                    {tabs.map((item) => (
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

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>

            <ModerationDialog
                url={
                    pending === null ? null : urlFor(pending.action, pending.id)
                }
                title={t(`reviews.admin.${pending?.action ?? 'dismiss'}Title`)}
                description={t(
                    `reviews.admin.${pending?.action ?? 'dismiss'}Hint`,
                )}
                submitLabel={t(
                    `reviews.admin.${pending?.action ?? 'dismiss'}Submit`,
                )}
                variant={pending?.action === 'hide' ? 'danger' : 'primary'}
                onClose={() => setPending(null)}
            />
        </>
    );
}

AdminReviewReports.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
