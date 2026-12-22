import { CircleAlert, CircleCheck, Info, TriangleAlert, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { useT } from '@/hooks/useT';

export type AlertTone = 'info' | 'success' | 'warning' | 'danger';

const tones: Record<AlertTone, { box: string; icon: ReactNode }> = {
    info: {
        box: 'border-info-border bg-info-bg text-info-fg',
        icon: <Info aria-hidden="true" className="size-5" />,
    },
    success: {
        box: 'border-success-border bg-success-bg text-success-fg',
        icon: <CircleCheck aria-hidden="true" className="size-5" />,
    },
    warning: {
        box: 'border-warning-border bg-warning-bg text-warning-fg',
        icon: <TriangleAlert aria-hidden="true" className="size-5" />,
    },
    danger: {
        box: 'border-danger-border bg-danger-bg text-danger-fg',
        icon: <CircleAlert aria-hidden="true" className="size-5" />,
    },
};

export type AlertProps = {
    tone?: AlertTone;
    title?: ReactNode;
    children?: ReactNode;
    /** Shows a labelled close button when provided. */
    onDismiss?: () => void;
    className?: string;
};

/**
 * Inline message. `danger` uses `role="alert"` (assertive); the others use
 * `role="status"` (polite). Colour is backed by an icon and text.
 * States: static banner; optional dismiss button (44px target).
 */
export function Alert({
    tone = 'info',
    title,
    children,
    onDismiss,
    className,
}: AlertProps) {
    const t = useT();
    const { box, icon } = tones[tone];

    return (
        <div
            role={tone === 'danger' ? 'alert' : 'status'}
            className={cn(
                'flex items-start gap-3 rounded-card border px-4 py-3',
                box,
                className,
            )}
        >
            <span className="mt-0.5 shrink-0">{icon}</span>
            <div className="min-w-0 flex-1 text-base">
                {title ? <p className="font-semibold">{title}</p> : null}
                {children ? <div className={title ? 'mt-0.5' : ''}>{children}</div> : null}
            </div>
            {onDismiss ? (
                <button
                    type="button"
                    onClick={onDismiss}
                    aria-label={t('common.close')}
                    className="-my-2 -mr-2 inline-flex size-11 shrink-0 items-center justify-center rounded-full transition-colors hover:bg-black/5"
                >
                    <X aria-hidden="true" className="size-5" />
                </button>
            ) : null}
        </div>
    );
}
