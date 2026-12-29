import { cn } from '@/lib/utils';

/** A house key with a green tag. */
export function Key({ className }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 90 40"
            aria-hidden="true"
            className={cn('block', className)}
        >
            <path
                d="M22 4a16 16 0 1 1 0 32 16 16 0 0 1 0-32Zm0 9a7 7 0 1 0 0 14 7 7 0 0 0 0-14Z"
                fillRule="evenodd"
                className="fill-accent-500"
            />
            <path
                d="M36 16h50v8h-6v8h-7v-8h-6v11h-7V24H36Z"
                className="fill-accent-500"
            />
        </svg>
    );
}
