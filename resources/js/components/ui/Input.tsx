import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { fieldControl } from './field';

export type InputProps = ComponentProps<'input'> & {
    invalid?: boolean;
    /** Decorative icon at the start (aria-hidden). */
    leadingIcon?: ReactNode;
    wrapperClassName?: string;
};

/**
 * Text input. Always pair with a visible `<Label>` (or `FormField`).
 * States: default / hover / focus-visible (green border + outline) /
 * disabled (sunken bg) / read-only / error (`invalid` -> red border +
 * `aria-invalid`; show the message with FormField).
 * Set `name`, `autoComplete`, `type` and `inputMode` for every field; use
 * `inputMode="numeric"` for price/size and Latin digits for phone/OTP.
 */
export function Input({
    invalid,
    leadingIcon,
    wrapperClassName,
    className,
    type = 'text',
    ...props
}: InputProps) {
    const control = (
        <input
            type={type}
            {...props}
            aria-invalid={invalid ? true : props['aria-invalid']}
            className={cn(fieldControl, leadingIcon ? 'pl-11' : '', className)}
        />
    );

    if (!leadingIcon) {
        return control;
    }

    return (
        <div className={cn('relative', wrapperClassName)}>
            <span
                aria-hidden="true"
                className="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink-subtle [&>svg]:size-5"
            >
                {leadingIcon}
            </span>
            {control}
        </div>
    );
}
