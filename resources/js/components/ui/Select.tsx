import { ChevronDown } from 'lucide-react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';
import { fieldControl } from './field';

export type SelectProps = ComponentProps<'select'> & {
    invalid?: boolean;
    wrapperClassName?: string;
};

/**
 * Native `<select>` (best on phones, keyboard and screen readers) with a
 * custom chevron. Explicit bg/colour so it is readable in forced-colour modes.
 * States: default / hover / focus / disabled / error (`invalid`).
 */
export function Select({
    invalid,
    wrapperClassName,
    className,
    children,
    ...props
}: SelectProps) {
    return (
        <div className={cn('relative', wrapperClassName)}>
            <select
                {...props}
                aria-invalid={invalid ? true : props['aria-invalid']}
                className={cn(
                    fieldControl,
                    'cursor-pointer appearance-none bg-surface pr-10 text-ink disabled:cursor-not-allowed',
                    className,
                )}
            >
                {children}
            </select>
            <ChevronDown
                aria-hidden="true"
                className="pointer-events-none absolute top-1/2 right-3 size-5 -translate-y-1/2 text-ink-muted"
            />
        </div>
    );
}
