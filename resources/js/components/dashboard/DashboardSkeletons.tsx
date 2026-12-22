import { Skeleton } from '@/components/ui';

/** Same footprint as a row of stat cards, so nothing jumps when data arrives. */
export function StatCardsSkeleton({ count = 5 }: { count?: number }) {
    return (
        <ul
            aria-hidden="true"
            className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5"
        >
            {Array.from({ length: count }, (_, index) => (
                <li key={index}>
                    <Skeleton className="h-28 w-full rounded-card" />
                </li>
            ))}
        </ul>
    );
}

/** Placeholder for a list of rows (activity feed, top listings). */
export function RowsSkeleton({ rows = 5 }: { rows?: number }) {
    return (
        <ul aria-hidden="true" className="space-y-3">
            {Array.from({ length: rows }, (_, index) => (
                <li key={index}>
                    <Skeleton className="h-11 w-full" />
                </li>
            ))}
        </ul>
    );
}
