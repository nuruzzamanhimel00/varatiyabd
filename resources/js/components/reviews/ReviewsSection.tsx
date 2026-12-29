import { PenLine } from 'lucide-react';
import { useState } from 'react';
import { CountUp } from '@/components/motion/CountUp';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDecimal, localizeDigits } from '@/lib/format';
import { authNav } from '@/lib/nav';
import type { SellerReviewsProps } from '@/types/reviews';
import { ReviewCard } from './ReviewCard';
import { ReviewForm } from './ReviewForm';
import { ReviewReportDialog } from './ReviewReportDialog';
import { StarRating } from './StarRating';

/**
 * Reviews on a public seller profile: rating summary, the write-a-review
 * form for eligible users and one page of approved reviews. Only rendered
 * when the server sent a `reviews` prop (the module is on).
 */
export function ReviewsSection({ reviews }: { reviews: SellerReviewsProps }) {
    const t = useT();
    const { locale } = useLocale();
    const [writing, setWriting] = useState(false);
    const [reporting, setReporting] = useState<number | null>(null);
    const { summary, list, viewer } = reviews;

    return (
        <section
            aria-labelledby="seller-reviews"
            className="mt-10 space-y-5 border-t border-line pt-6"
        >
            <h2 id="seller-reviews" className="text-xl font-semibold text-ink">
                {t('reviews.title')}
            </h2>

            {summary.count > 0 ? (
                <div className="flex flex-col gap-4 rounded-card border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-center sm:gap-8 sm:p-5">
                    <div className="space-y-1">
                        <p className="text-4xl font-bold text-ink tabular-nums">
                            {formatDecimal(summary.average, locale)}
                        </p>
                        <StarRating value={summary.average} size="lg" />
                        <p className="text-sm text-ink-muted">
                            <CountUp value={summary.count}>
                                {(count) =>
                                    t('reviews.summary.count', {
                                        plural: summary.count,
                                        count,
                                    })
                                }
                            </CountUp>
                        </p>
                    </div>
                    <ul
                        className="min-w-0 flex-1 space-y-1.5"
                        aria-label={t('reviews.summary.distribution')}
                    >
                        {[5, 4, 3, 2, 1].map((star) => {
                            const total =
                                summary.distribution[String(star)] ?? 0;

                            return (
                                <li
                                    key={star}
                                    className="flex items-center gap-2 text-sm text-ink-muted"
                                >
                                    <span className="w-14 shrink-0">
                                        {t('reviews.summary.star', {
                                            count: localizeDigits(star, locale),
                                        })}
                                    </span>
                                    <span
                                        aria-hidden="true"
                                        className="h-2 flex-1 overflow-hidden rounded-pill bg-surface-sunken"
                                    >
                                        <span
                                            className="block h-full rounded-pill bg-accent-500"
                                            style={{
                                                width: `${(total / summary.count) * 100}%`,
                                            }}
                                        />
                                    </span>
                                    <span className="w-8 shrink-0 text-end tabular-nums">
                                        {localizeDigits(total, locale)}
                                    </span>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ) : null}

            {viewer.pending > 0 ? (
                <Alert tone="info">{t('reviews.pending')}</Alert>
            ) : null}

            {writing && viewer.can_review ? (
                <ReviewForm
                    sellerId={reviews.seller_id}
                    viewer={viewer}
                    onDone={() => setWriting(false)}
                    onCancel={() => setWriting(false)}
                />
            ) : viewer.can_review ? (
                <Button
                    leadingIcon={
                        <PenLine aria-hidden="true" className="size-5" />
                    }
                    onClick={() => setWriting(true)}
                >
                    {t('reviews.write')}
                </Button>
            ) : viewer.message ? (
                <p className="max-w-prose text-base text-ink-muted">
                    {viewer.message}
                </p>
            ) : null}

            {!viewer.signed_in ? (
                <p className="flex flex-wrap items-center gap-3 text-base text-ink-muted">
                    {t('reviews.guestHint')}
                    <ButtonLink
                        href={authNav.login}
                        size="sm"
                        variant="outline"
                    >
                        {t('nav.login')}
                    </ButtonLink>
                </p>
            ) : null}

            {list.data.length === 0 ? (
                <EmptyState
                    headingAs="h3"
                    title={t('reviews.empty.title')}
                    description={t('reviews.empty.body')}
                />
            ) : (
                <ul className="space-y-3">
                    {list.data.map((review) => (
                        <li key={review.id}>
                            <ReviewCard
                                review={review}
                                onReport={setReporting}
                            />
                        </li>
                    ))}
                </ul>
            )}

            <Pagination links={list.links} preserveScroll />

            <ReviewReportDialog
                reviewId={reporting}
                onClose={() => setReporting(null)}
            />
        </section>
    );
}
