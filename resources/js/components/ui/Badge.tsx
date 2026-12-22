import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type BadgeTone =
    | 'neutral'
    | 'brand'
    | 'success'
    | 'warning'
    | 'danger'
    | 'info'
    | 'accent';

const tones: Record<BadgeTone, string> = {
    neutral: 'border-line bg-surface-sunken text-ink-muted',
    brand: 'border-brand-200 bg-brand-100 text-brand-800',
    success: 'border-success-border bg-success-bg text-success-fg',
    warning: 'border-warning-border bg-warning-bg text-warning-fg',
    danger: 'border-danger-border bg-danger-bg text-danger-fg',
    info: 'border-info-border bg-info-bg text-info-fg',
    accent: 'border-accent-500 bg-accent-100 text-accent-800',
};

export type BadgeProps = ComponentProps<'span'> & {
    tone?: BadgeTone;
    /** Decorative icon before the text (status is never colour only). */
    icon?: ReactNode;
};

/**
 * Small label / chip. Colour always travels with text (and ideally an icon).
 * Not interactive; removable chips need their own labelled button.
 * Text stays >= 14px; every tone pair is >= 4.5:1.
 */
export function Badge({
    tone = 'neutral',
    icon,
    className,
    children,
    ...props
}: BadgeProps) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-pill border px-2.5 py-0.5 text-sm leading-6 font-medium [&>svg]:size-4 [&>svg]:shrink-0',
                tones[tone],
                className,
            )}
            {...props}
        >
            {icon}
            {children}
        </span>
    );
}
