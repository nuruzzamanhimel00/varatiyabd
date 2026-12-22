import { Skeleton } from '@/components/ui/Skeleton';
import { useT } from '@/hooks/useT';

/**
 * Loading placeholder with the same box as PropertyCard (4:3 image, same
 * paddings) so swapping in real data causes no layout shift. The wrapper is a
 * polite status so assistive tech hears "Loading" once, not per skeleton.
 */
export function PropertyCardSkeleton() {
    const t = useT();

    return (
        <div
            role="status"
            aria-busy="true"
            className="flex h-full flex-col overflow-hidden rounded-card border border-line bg-surface shadow-card"
        >
            <span className="sr-only">{t('common.loading')}</span>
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
