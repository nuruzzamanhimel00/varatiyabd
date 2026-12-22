import { useId } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type RadioProps = Omit<ComponentProps<'input'>, 'type'> & {
    label: ReactNode;
    description?: ReactNode;
    invalid?: boolean;
    wrapperClassName?: string;
};

/**
 * Radio with a single label+control hit target. Group with `FieldGroup` so the
 * question is a `<legend>`. Same states as Checkbox (the dot is shape, not colour only).
 */
export function Radio({
    label,
    description,
    invalid,
    wrapperClassName,
    className,
    id,
    ...props
}: RadioProps) {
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
                    type="radio"
                    id={inputId}
                    aria-describedby={descriptionId}
                    aria-invalid={invalid || undefined}
                    className={cn(
                        'peer absolute inset-0 size-6 cursor-pointer appearance-none rounded-full border-2 border-line-strong bg-surface transition-colors duration-150',
                        'group-hover:border-ink-subtle checked:border-brand-600 aria-[invalid=true]:border-danger-solid disabled:cursor-not-allowed',
                        className,
                    )}
                    {...props}
                />
                <span
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 m-auto size-3 rounded-full bg-brand-600 opacity-0 peer-checked:opacity-100"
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
