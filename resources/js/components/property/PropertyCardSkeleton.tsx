import { Skeleton } from '@/components/ui/Skeleton';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';

/**
 * Loading placeholder with the same box as PropertyCard (4:3 image, same
 * paddings) so swapping in real data causes no layout shift. Purely visual
 * (`aria-hidden`): announce the loading state once per group with
 * `PropertyCardSkeletonGrid`, not once per card.
 */
export function PropertyCardSkeleton() {
    return (
        <div
            aria-hidden="true"
            className="flex h-full flex-col overflow-hidden rounded-card border border-line bg-surface shadow-card"
        >
            <Skeleton className="aspect-[4/3] rounded-none" />
            <div className="flex flex-1 flex-col gap-3 p-4">
                <Skeleton className="h-5 w-1/3" />
                <Skeleton className="h-14 w-full" />
                <Skeleton className="h-5 w-2/3" />
                <Skeleton className="h-7 w-1/2" />
                <Skeleton className="h-5 w-full" />
            </div>
        </div>
    );
}

export type PropertyCardSkeletonGridProps = {
    count?: number;
    /** Classes for the list (grid / stack layout). */
    className?: string;
};

/** A list of skeleton cards inside ONE polite `role="status"` wrapper. */
export function PropertyCardSkeletonGrid({
    count = 3,
    className,
}: PropertyCardSkeletonGridProps) {
    const t = useT();

    return (
        <div role="status" aria-busy="true">
            <span className="sr-only">{t('common.loading')}</span>
            <ul aria-hidden="true" className={cn(className)}>
                {Array.from({ length: count }, (_, index) => (
                    <li key={index}>
                        <PropertyCardSkeleton />
                    </li>
                ))}
            </ul>
        </div>
    );
}
