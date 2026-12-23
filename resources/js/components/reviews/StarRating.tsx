import { Star } from 'lucide-react';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDecimal } from '@/lib/format';
import { cn } from '@/lib/utils';

export type StarRatingProps = {
    /** 0 to 5; decimals fill the last star partially. */
    value: number;
    size?: 'sm' | 'md' | 'lg';
    className?: string;
};

const sizes = { sm: 'size-4', md: 'size-5', lg: 'size-7' } as const;

/**
 * Read-only star display. The row is one image for assistive technology
 * ("4.5 out of 5 stars"); the stars themselves are decorative. The filled
 * layer is clipped to the value, so averages show partial stars.
 */
export function StarRating({ value, size = 'md', className }: StarRatingProps) {
    const t = useT();
    const { locale } = useLocale();
    const clamped = Math.min(5, Math.max(0, value));
    const stars = [0, 1, 2, 3, 4];

    const row = (filled: boolean) => (
        <span className="flex gap-0.5">
            {stars.map((star) => (
                <Star
                    key={star}
                    aria-hidden="true"
                    className={cn(
                        sizes[size],
                        'shrink-0',
                        filled
                            ? 'fill-accent-500 text-accent-500'
                            : 'text-line-strong',
                    )}
                />
            ))}
        </span>
    );

    return (
        <span
            role="img"
            aria-label={t('reviews.stars.label', {
                value: formatDecimal(clamped, locale),
            })}
            className={cn('relative inline-flex', className)}
        >
            {row(false)}
            <span
                aria-hidden="true"
                className="absolute inset-y-0 start-0 overflow-hidden"
                style={{ width: `${(clamped / 5) * 100}%` }}
            >
                {row(true)}
            </span>
        </span>
    );
}
