import { cn } from '@/lib/utils';
import { useT } from '@/hooks/useT';

type SpinnerProps = {
    size?: 'sm' | 'md' | 'lg';
    /** Accessible label. Pass `false` when the parent already announces loading (e.g. a Button). */
    label?: string | false;
    className?: string;
};

const sizes = {
    sm: 'size-4',
    md: 'size-6',
    lg: 'size-10',
} as const;

/**
 * Loading indicator.
 * States: spins only under `motion-safe`; with reduced motion it shows a
 * static arc, so always pair it with text where the wait matters.
 */
export function Spinner({ size = 'md', label, className }: SpinnerProps) {
    const t = useT();
    const accessibleLabel = label === undefined ? t('common.loading') : label;

    return (
        <span
            role={accessibleLabel ? 'status' : undefined}
            aria-hidden={accessibleLabel ? undefined : true}
            className={cn('inline-flex shrink-0', className)}
        >
            <svg
                className={cn(sizes[size], 'motion-safe:animate-spin')}
                viewBox="0 0 24 24"
                fill="none"
                aria-hidden="true"
            >
                <circle
                    cx="12"
                    cy="12"
                    r="9"
                    stroke="currentColor"
                    strokeWidth="3"
                    opacity="0.25"
                />
                <path
                    d="M21 12a9 9 0 0 0-9-9"
                    stroke="currentColor"
                    strokeWidth="3"
                    strokeLinecap="round"
                />
            </svg>
            {accessibleLabel ? (
                <span className="sr-only">{accessibleLabel}</span>
            ) : null}
        </span>
    );
}
