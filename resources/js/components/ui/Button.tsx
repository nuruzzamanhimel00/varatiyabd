import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { Spinner } from './Spinner';

export type ButtonVariant =
    | 'primary'
    | 'secondary'
    | 'outline'
    | 'ghost'
    | 'danger';

export type ButtonSize = 'sm' | 'md' | 'lg' | 'icon';

type ButtonStyleOptions = {
    variant?: ButtonVariant;
    size?: ButtonSize;
    fullWidth?: boolean;
};

const base =
    'relative inline-flex items-center justify-center gap-2 rounded-pill text-center font-semibold leading-normal ' +
    'transition-colors duration-150 select-none ' +
    'disabled:cursor-not-allowed disabled:opacity-60 aria-disabled:cursor-not-allowed aria-disabled:opacity-60';

const variants: Record<ButtonVariant, string> = {
    // White on brand-600 = 5.02:1. Never swap for brand-500.
    primary:
        'bg-brand-600 text-white hover:bg-brand-700 active:bg-brand-800 shadow-sm',
    secondary:
        'bg-brand-100 text-brand-800 hover:bg-brand-200 active:bg-brand-300',
    outline:
        'border border-line-strong bg-surface text-ink hover:border-ink-subtle hover:bg-surface-sunken active:bg-line',
    ghost: 'text-ink-muted hover:bg-surface-sunken hover:text-ink active:bg-line',
    danger:
        'bg-danger-solid text-white hover:bg-danger-solid-hover active:bg-danger-fg shadow-sm',
};

// Every size keeps a 44px (min-h-11) touch target.
const sizes: Record<ButtonSize, string> = {
    sm: 'min-h-11 px-4 py-1.5 text-sm',
    md: 'min-h-11 px-5 py-2 text-base',
    lg: 'min-h-12 px-7 py-2.5 text-lg',
    icon: 'size-11 p-0 text-base',
};

/** Class string shared by `Button` and `ButtonLink` so links can look like buttons. */
export function buttonVariants({
    variant = 'primary',
    size = 'md',
    fullWidth = false,
}: ButtonStyleOptions = {}): string {
    return cn(base, variants[variant], sizes[size], fullWidth && 'w-full');
}

export type ButtonProps = ComponentProps<'button'> &
    ButtonStyleOptions & {
        /** Spinner + aria-busy + disabled; width is kept (label is dimmed, not removed). */
        loading?: boolean;
        leadingIcon?: ReactNode;
        trailingIcon?: ReactNode;
    };

/**
 * Button.
 * States: default / hover / active / focus-visible (global ring) /
 * disabled (60% opacity, not-allowed) / loading (spinner, aria-busy,
 * `aria-disabled`: clicks are ignored but the button keeps keyboard focus).
 * To explain a blocked action, use `aria-disabled` + `aria-describedby`
 * instead of `disabled` so the button stays focusable.
 * `type` defaults to "button": pass `type="submit"` for form submits.
 * `size="icon"` buttons MUST have an `aria-label`.
 */
export function Button({
    variant,
    size,
    fullWidth,
    loading = false,
    leadingIcon,
    trailingIcon,
    className,
    children,
    disabled,
    type = 'button',
    onClick,
    'aria-disabled': ariaDisabled,
    ...props
}: ButtonProps) {
    return (
        <button
            type={type}
            disabled={disabled}
            aria-disabled={loading || ariaDisabled || undefined}
            aria-busy={loading || undefined}
            onClick={(event) => {
                if (loading || ariaDisabled === true || ariaDisabled === 'true') {
                    event.preventDefault();

                    return;
                }

                onClick?.(event);
            }}
            className={cn(buttonVariants({ variant, size, fullWidth }), className)}
            {...props}
        >
            <span
                className={cn(
                    'inline-flex items-center justify-center gap-2',
                    loading && 'opacity-0',
                )}
            >
                {leadingIcon}
                {children}
                {trailingIcon}
            </span>
            {loading ? (
                <span className="absolute inset-0 flex items-center justify-center">
                    <Spinner size="sm" label={false} />
                </span>
            ) : null}
        </button>
    );
}
