import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';
import { useT } from '@/hooks/useT';

export type LabelProps = ComponentProps<'label'> & {
    /** Adds a visual asterisk (the control itself should also set `required`). */
    required?: boolean;
    /** Appends the localised "Optional" hint. */
    optional?: boolean;
};

/** Visible form label. Clickable via `htmlFor`; never replace with a placeholder. */
export function Label({
    required,
    optional,
    className,
    children,
    ...props
}: LabelProps) {
    const t = useT();

    return (
        <label
            className={cn('block text-sm font-medium text-ink', className)}
            {...props}
        >
            {children}
            {required ? (
                <span aria-hidden="true" className="ml-0.5 text-danger-fg">
                    *
                </span>
            ) : null}
            {optional ? (
                <span className="ml-1.5 font-normal text-ink-subtle">
                    ({t('common.optional')})
                </span>
            ) : null}
        </label>
    );
}
