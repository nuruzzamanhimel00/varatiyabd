import { router, usePage } from '@inertiajs/react';
import { Star } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { ModerationDialog } from '@/components/reviews/ModerationDialog';
import { ReviewModerationHeader } from '@/components/reviews/ReviewModerationHeader';
import { ReviewStatusBadge } from '@/components/reviews/ReviewStatusBadge';
import { StarRating } from '@/components/reviews/StarRating';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { Input } from '@/components/ui/Input';
import { Pagination } from '@/components/ui/Pagination';
import { Skeleton } from '@/components/ui/Skeleton';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate, localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminLayout } from '@/layouts';
import { approve, hide, index, reject, restore } from '@/routes/admin/reviews';
import { index as reportsIndex } from '@/routes/admin/reviews/reports';
import type { Paginated } from '@/types/discovery';
import type { AdminReviewRow, ReviewStatus } from '@/types/reviews';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    reviews: Paginated<AdminReviewRow>;
    filters: { status: ReviewStatus | 'all'; q: string | null };
    counts: Record<ReviewStatus, number>;
    statuses: ReviewStatus[];
    open_reports: number;
    module_enabled: boolean;
}>;

type Pending = { kind: 'reject' | 'hide'; id: number };

export default function AdminReviewsIndex() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { reviews, filters, counts, statuses, open_reports, module_enabled } =
        usePage<Props>().props;
    const [query, setQuery] = useState(filters.q ?? '');
    const [pending, setPending] = useState<Pending | null>(null);

    const act = (url: string) =>
        router.post(localize(url), {}, { preserveScroll: true });

    const search = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            localize(
                index.url({
                    query: {
                        status: filters.status,
                        ...(query.trim() ? { q: query.trim() } : {}),
                    },
                }),
            ),
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    const tabs: { id: ReviewStatus | 'all'; label: string; count?: number }[] =
        [
            ...statuses.map((status) => ({
                id: status,
                label: t(`reviews.status.${status}`),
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
                        <Skeleton className="h-28 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (reviews.data.length === 0) {
        content = (
            <EmptyState
                icon={<Star />}
                title={t('reviews.admin.empty.title')}
                description={t('reviews.admin.empty.body')}
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {reviews.data.map((review) => (
                        <li
                            key={review.id}
                            className="space-y-3 rounded-card border border-line bg-surface p-4 shadow-card"
                        >
                            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <StarRating value={review.rating} />
                                <ReviewStatusBadge status={review.status} />
                                {review.open_reports > 0 ? (
                                    <AppLink
                                        href={reportsIndex.url()}
                                        className="text-sm font-medium text-warning-fg underline"
                                    >
                                        {t('reviews.admin.openReports', {
                                            plural: review.open_reports,
                                            count: localizeDigits(
                                                review.open_reports,
                                                locale,
                                            ),
                                        })}
                                    </AppLink>
                                ) : null}
                            </div>
                            <p className="text-sm text-ink-muted">
                                {t('reviews.admin.byAbout', {
                                    reviewer: review.reviewer_name,
                                    seller: review.seller_name,
                                })}
                                {review.created_at
                                    ? ` · ${formatDate(review.created_at, locale)}`
                                    : ''}
                            </p>
                            {review.title ? (
                                <p className="text-base font-semibold break-words text-ink">
                                    {review.title}
                                </p>
                            ) : null}
                            <p className="max-w-prose text-base leading-7 break-words whitespace-pre-line text-ink">
                                {review.body}
                            </p>
                            {review.moderation_note ? (
                                <p className="text-sm text-ink-muted">
                                    {t('reviews.admin.lastNote', {
                                        note: review.moderation_note,
                                    })}
                                </p>
                            ) : null}
                            {review.transitions.length > 0 ? (
                                <div className="flex flex-wrap gap-2">
                                    {review.status === 'pending' ? (
                                        <>
                                            <Button
                                                size="sm"
                                                onClick={() =>
                                                    act(approve(review.id).url)
                                                }
                                            >
                                                {t('reviews.admin.approve')}
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="danger"
                                                onClick={() =>
                                                    setPending({
                                                        kind: 'reject',
                                                        id: review.id,
                                                    })
                                                }
                                            >
                                                {t('reviews.admin.reject')}
                                            </Button>
                                        </>
                                    ) : null}
                                    {review.status === 'approved' ? (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                setPending({
                                                    kind: 'hide',
                                                    id: review.id,
                                                })
                                            }
                                        >
                                            {t('reviews.admin.hide')}
                                        </Button>
                                    ) : null}
                                    {review.status === 'hidden' ? (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                act(restore(review.id).url)
                                            }
                                        >
                                            {t('reviews.admin.restore')}
                                        </Button>
                                    ) : null}
                                </div>
                            ) : null}
                        </li>
                    ))}
                </ul>
                <Pagination
                    links={reviews.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('reviews.admin.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <ReviewModerationHeader
                    current="reviews"
                    moduleEnabled={module_enabled}
                    openReports={open_reports}
                />

                <nav
                    aria-label={t('reviews.admin.filter.status')}
                    className="mt-4 flex flex-wrap gap-1 border-b border-line"
                >
                    {tabs.map((item) => (
                        <AppLink
                            key={item.id}
                            href={index.url({
                                query: {
                                    status: item.id,
                                    ...(filters.q ? { q: filters.q } : {}),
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

                <form
                    role="search"
                    onSubmit={search}
                    className="mt-4 flex max-w-md gap-2"
                >
                    <Input
                        type="search"
                        name="q"
                        aria-label={t('reviews.admin.search')}
                        placeholder={t('reviews.admin.search')}
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                    />
                    <Button type="submit" variant="outline">
                        {t('reviews.admin.searchButton')}
                    </Button>
                </form>

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>

            <ModerationDialog
                url={
                    pending === null
                        ? null
                        : pending.kind === 'reject'
                          ? reject(pending.id).url
                          : hide(pending.id).url
                }
                title={t(`reviews.admin.${pending?.kind ?? 'reject'}Title`)}
                description={t(
                    `reviews.admin.${pending?.kind ?? 'reject'}Hint`,
                )}
                submitLabel={t(`reviews.admin.${pending?.kind ?? 'reject'}`)}
                required={pending?.kind === 'reject'}
                variant={pending?.kind === 'reject' ? 'danger' : 'primary'}
                onClose={() => setPending(null)}
            />
        </>
    );
}

AdminReviewsIndex.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
