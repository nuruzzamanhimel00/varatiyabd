import { Star } from 'lucide-react';
import { useId, useState } from 'react';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';

export type StarInputProps = {
    /** Selected stars as a string ("" while nothing is chosen). */
    value: string;
    onChange: (value: string) => void;
    name?: string;
    invalid?: boolean;
    describedBy?: string;
};

const STARS = [1, 2, 3, 4, 5] as const;

/**
 * Star picker built on native radio buttons: Tab enters the group and the
 * arrow keys move the choice, with no custom key handling to get wrong. Each
 * star is a 44px target with a visible focus ring and a text label for screen
 * readers; the stars up to the hovered or chosen one are filled.
 */
export function StarInput({
    value,
    onChange,
    name = 'rating',
    invalid,
    describedBy,
}: StarInputProps) {
    const t = useT();
    const { locale } = useLocale();
    const groupId = useId();
    const [hovered, setHovered] = useState<number | null>(null);
    const chosen = Number(value) || 0;
    const shown = hovered ?? chosen;

    return (
        <div
            role="radiogroup"
            aria-label={t('reviews.form.rating')}
            aria-invalid={invalid ? true : undefined}
            aria-describedby={describedBy}
            className="flex items-center"
            onMouseLeave={() => setHovered(null)}
        >
            {STARS.map((star) => (
                <label
                    key={star}
                    className="relative inline-flex size-11 cursor-pointer items-center justify-center"
                    onMouseEnter={() => setHovered(star)}
                >
                    <input
                        type="radio"
                        name={`${name}-${groupId}`}
                        value={star}
                        checked={chosen === star}
                        onChange={() => onChange(String(star))}
                        className="peer sr-only"
                    />
                    <span className="sr-only">
                        {t('reviews.stars.pick', {
                            count: localizeDigits(star, locale),
                            plural: star,
                        })}
                    </span>
                    <Star
                        aria-hidden="true"
                        className={cn(
                            'size-8 transition-colors duration-150 motion-reduce:transition-none',
                            star <= shown
                                ? 'fill-accent-500 text-accent-500'
                                : 'text-line-strong',
                        )}
                    />
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-0.5 rounded-card peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600"
                    />
                </label>
            ))}
        </div>
    );
}
