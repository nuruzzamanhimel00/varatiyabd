import { Flag } from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate } from '@/lib/format';
import type { PublicReview } from '@/types/reviews';
import { StarRating } from './StarRating';

export type ReviewCardProps = {
    review: PublicReview;
    onReport?: (reviewId: number) => void;
    /** Extra content under the review (the seller's reply form, status badges). */
    footer?: ReactNode;
};

/**
 * One review. Title, body and reply are rendered as text nodes (React
 * escapes them), with line breaks kept by CSS: nothing is ever treated as HTML.
 */
export function ReviewCard({ review, onReport, footer }: ReviewCardProps) {
    const t = useT();
    const { locale } = useLocale();

    return (
        <article className="space-y-3 rounded-card border border-line bg-surface p-4 shadow-card sm:p-5">
            <header className="flex flex-wrap items-center gap-x-3 gap-y-1">
                <StarRating value={review.rating} />
                <p className="text-sm text-ink-muted">
                    <span className="font-medium text-ink">
                        {review.reviewer}
                    </span>
                    {review.published_at
                        ? ` · ${formatDate(review.published_at, locale)}`
                        : ''}
                </p>
                {review.is_mine ? (
                    <Badge tone="brand">{t('reviews.mine')}</Badge>
                ) : null}
            </header>

            {review.title ? (
                <h3 className="text-lg font-semibold break-words text-ink">
                    {review.title}
                </h3>
            ) : null}
            <p className="max-w-prose text-base leading-7 break-words whitespace-pre-line text-ink">
                {review.body}
            </p>

            {review.reply ? (
                <div className="rounded-card border-s-4 border-brand-300 bg-surface-muted p-3">
                    <p className="text-sm font-semibold text-ink">
                        {t('reviews.reply.fromSeller')}
                        {review.reply.at
                            ? ` · ${formatDate(review.reply.at, locale)}`
                            : ''}
                    </p>
                    <p className="mt-1 text-base leading-7 break-words whitespace-pre-line text-ink">
                        {review.reply.body}
                    </p>
                </div>
            ) : null}

            {footer}

            {review.can_report && onReport ? (
                <div>
                    <Button
                        variant="ghost"
                        size="sm"
                        leadingIcon={
                            <Flag aria-hidden="true" className="size-4" />
                        }
                        onClick={() => onReport(review.id)}
                    >
                        {t('reviews.report.open')}
                    </Button>
                </div>
            ) : null}
        </article>
    );
}
