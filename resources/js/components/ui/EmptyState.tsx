import type { ElementType, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type EmptyStateProps = {
    /** A lucide icon element, e.g. `<SearchX />` (decorative). */
    icon?: ReactNode;
    /** A drawing instead of the icon (decorative). */
    art?: ReactNode;
    title: ReactNode;
    description?: ReactNode;
    /** One primary action (e.g. a ButtonLink "Reset filters"). */
    action?: ReactNode;
    /** Heading level so the page outline stays correct. */
    headingAs?: 'h2' | 'h3' | 'h4';
    className?: string;
};

/**
 * "Nothing here" view: icon, one-line reason, one action. Every list, search
 * and dashboard widget needs one.
 */
export function EmptyState({
    icon,
    art,
    title,
    description,
    action,
    headingAs = 'h2',
    className,
}: EmptyStateProps) {
    const Heading = headingAs as ElementType;

    return (
        <div
            className={cn(
                'flex flex-col items-center rounded-card border border-dashed border-line-strong bg-surface px-6 py-12 text-center',
                className,
            )}
        >
            {art ? <div className="mb-4">{art}</div> : null}
            {icon && !art ? (
                <span
                    aria-hidden="true"
                    className="mb-4 flex size-14 items-center justify-center rounded-full bg-brand-50 text-brand-600 [&>svg]:size-7"
                >
                    {icon}
                </span>
            ) : null}
            <Heading className="text-lg font-semibold text-ink">{title}</Heading>
            {description ? (
                <p className="mt-1 max-w-md text-base text-ink-muted">
                    {description}
                </p>
            ) : null}
            {action ? <div className="mt-5">{action}</div> : null}
        </div>
    );
}
