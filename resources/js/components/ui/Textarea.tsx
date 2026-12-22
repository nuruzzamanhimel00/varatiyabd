import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';
import { fieldControl } from './field';

export type TextareaProps = ComponentProps<'textarea'> & {
    invalid?: boolean;
};

/**
 * Multi-line input. Same states as Input (default / hover / focus / disabled /
 * read-only / error). Vertical resize only; leading-7 keeps Bangla readable.
 */
export function Textarea({
    invalid,
    className,
    rows = 4,
    ...props
}: TextareaProps) {
    return (
        <textarea
            rows={rows}
            {...props}
            aria-invalid={invalid ? true : props['aria-invalid']}
            className={cn(fieldControl, 'min-h-28 resize-y py-2.5 leading-7', className)}
        />
    );
}
