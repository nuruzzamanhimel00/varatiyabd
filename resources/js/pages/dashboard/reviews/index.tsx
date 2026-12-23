import { usePage } from '@inertiajs/react';
import { Star } from 'lucide-react';
import type { ReactNode } from 'react';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { ReviewCard } from '@/components/reviews/ReviewCard';
import { ReviewStatusBadge } from '@/components/reviews/ReviewStatusBadge';
import { SellerReplyForm } from '@/components/reviews/SellerReplyForm';
import { StarRating } from '@/components/reviews/StarRating';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { Skeleton } from '@/components/ui/Skeleton';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDecimal, localizeDigits } from '@/lib/format';
import { DashboardLayout } from '@/layouts';
import type { Paginated } from '@/types/discovery';
import type { ReviewSummary, SellerReviewRow } from '@/types/reviews';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    reviews: Paginated<SellerReviewRow>;
    summary: ReviewSummary;
    reply_max: number;
}>;

export default function SellerReviewsIndex() {
    const t = useT();
    const { locale } = useLocale();
    const loading = usePageLoading();
    const { reviews, summary, reply_max } = usePage<Props>().props;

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
    } else if (reviews.data.length === 0) {
        content = (
            <EmptyState
                icon={<Star />}
                title={t('reviews.seller.empty.title')}
                description={t('reviews.seller.empty.body')}
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {reviews.data.map((review) => (
                        <li key={review.id}>
                            <ReviewCard
                                review={review}
                                footer={
                                    <>
                                        {review.status === 'hidden' ? (
                                            <ReviewStatusBadge status="hidden" />
                                        ) : null}
                                        {review.can_reply ? (
                                            <SellerReplyForm
                                                reviewId={review.id}
                                                max={reply_max}
                                            />
                                        ) : null}
                                    </>
                                }
                            />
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
            <PageTitle title={t('reviews.seller.title')} />
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('reviews.seller.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('reviews.seller.subtitle')}
                </p>

                {summary.count > 0 ? (
                    <p className="mt-4 flex flex-wrap items-center gap-2 text-base text-ink">
                        <StarRating value={summary.average} />
                        <span className="font-semibold tabular-nums">
                            {formatDecimal(summary.average, locale)}
                        </span>
                        <span className="text-ink-muted">
                            {t('reviews.summary.count', {
                                plural: summary.count,
                                count: localizeDigits(summary.count, locale),
                            })}
                        </span>
                    </p>
                ) : null}

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>
        </>
    );
}

SellerReviewsIndex.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
