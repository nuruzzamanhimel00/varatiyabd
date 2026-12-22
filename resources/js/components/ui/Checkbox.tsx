import { Check } from 'lucide-react';
import { useId } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type CheckboxProps = Omit<ComponentProps<'input'>, 'type'> & {
    label: ReactNode;
    description?: ReactNode;
    invalid?: boolean;
    wrapperClassName?: string;
};

/**
 * Checkbox with its label as ONE hit target (label wraps the control; row is
 * at least 44px tall, the box is 24px). Group related boxes in a `FieldGroup`.
 * States: default / hover (border darkens) / focus-visible (ring on the box) /
 * checked (brand-600 fill + check icon, not colour only) / disabled / error.
 */
export function Checkbox({
    label,
    description,
    invalid,
    wrapperClassName,
    className,
    id,
    ...props
}: CheckboxProps) {
    const generatedId = useId();
    const inputId = id ?? generatedId;
    const descriptionId = description ? `${inputId}-description` : undefined;

    return (
        <label
            htmlFor={inputId}
            className={cn(
                'group flex min-h-11 cursor-pointer items-start gap-3 py-2 has-disabled:cursor-not-allowed has-disabled:opacity-60',
                wrapperClassName,
            )}
        >
            <span className="relative mt-0.5 inline-flex size-6 shrink-0">
                <input
                    type="checkbox"
                    id={inputId}
                    aria-describedby={descriptionId}
                    aria-invalid={invalid || undefined}
                    className={cn(
                        'peer absolute inset-0 size-6 cursor-pointer appearance-none rounded-md border-2 border-line-strong bg-surface transition-colors duration-150',
                        'group-hover:border-ink-subtle checked:border-brand-600 checked:bg-brand-600 checked:group-hover:border-brand-700 checked:group-hover:bg-brand-700',
                        'aria-[invalid=true]:border-danger-solid disabled:cursor-not-allowed',
                        className,
                    )}
                    {...props}
                />
                <Check
                    aria-hidden="true"
                    strokeWidth={3}
                    className="pointer-events-none absolute inset-0 m-auto size-4 text-white opacity-0 peer-checked:opacity-100"
                />
            </span>
            <span className="min-w-0">
                <span className="block text-base text-ink">{label}</span>
                {description ? (
                    <span
                        id={descriptionId}
                        className="block text-sm text-ink-muted"
                    >
                        {description}
                    </span>
                ) : null}
            </span>
        </label>
    );
}
