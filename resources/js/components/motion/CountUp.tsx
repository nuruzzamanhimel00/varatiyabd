import type { ReactNode } from 'react';
import { useCountUp } from '@/hooks/useCountUp';
import { useInView } from '@/hooks/useInView';
import { useLocale } from '@/hooks/useLocale';
import { formatNumber } from '@/lib/format';

/**
 * A number that runs up when it comes into view. `children` puts the formatted number in
 * its sentence. Screen readers get the final text only.
 */
export function CountUp({
    value,
    children = (number) => number,
}: {
    value: number;
    children?: (number: string) => ReactNode;
}) {
    const { locale } = useLocale();
    const [ref, seen] = useInView<HTMLSpanElement>(1);
    const current = useCountUp(value, seen);

    return (
        <span ref={ref} className="tabular-nums">
            <span className="sr-only">
                {children(formatNumber(value, locale))}
            </span>
            <span aria-hidden="true">
                {children(formatNumber(current, locale))}
            </span>
        </span>
    );
}
