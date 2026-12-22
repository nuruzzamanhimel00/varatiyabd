import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

/**
 * Placeholder block. Give it the SAME dimensions as the final content to avoid
 * layout shift. Pulses only under `motion-safe`; hidden from assistive tech
 * (announce loading with `aria-busy` on the region instead).
 */
export function Skeleton({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            aria-hidden="true"
            className={cn(
                'rounded-control bg-line motion-safe:animate-pulse',
                className,
            )}
            {...props}
        />
    );
}

/** Lines of text placeholder; last line is shorter. */
export function SkeletonText({
    lines = 3,
    className,
}: {
    lines?: number;
    className?: string;
}) {
    return (
        <div aria-hidden="true" className={cn('space-y-2', className)}>
            {Array.from({ length: lines }, (_, index) => (
                <Skeleton
                    key={index}
                    className={cn('h-4', index === lines - 1 ? 'w-2/3' : 'w-full')}
                />
            ))}
        </div>
    );
}
