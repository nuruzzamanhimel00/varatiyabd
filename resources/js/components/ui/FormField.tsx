import { CircleAlert } from 'lucide-react';
import { cloneElement, isValidElement, useId } from 'react';
import type { ReactElement, ReactNode } from 'react';
import { useLocale } from '@/hooks/useLocale';
import { localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';

/** Server messages carry ASCII digits ("42 seconds"); show Bangla digits in bn. */
function useLocalizedMessage(message: ReactNode): ReactNode {
    const { locale } = useLocale();

    return typeof message === 'string'
        ? localizeDigits(message, locale)
        : message;
}
import { Label } from './Label';

/** Props injected into the control so label, helper and error stay wired. */
export type FormFieldControlProps = {
    id: string;
    'aria-describedby'?: string;
    'aria-invalid'?: true;
    required?: boolean;
};

export type FormFieldProps = {
    label: ReactNode;
    /** Helper text under the control. */
    helper?: ReactNode;
    /** Validation message. Renders with an icon + text (never colour only). */
    error?: ReactNode;
    required?: boolean;
    optional?: boolean;
    /** Override the generated id (keeps `htmlFor`, errors and hints in sync). */
    id?: string;
    className?: string;
    /** A single control element, or a render function receiving the wiring props. */
    children:
        | ReactElement<Record<string, unknown>>
        | ((props: FormFieldControlProps) => ReactNode);
};

/**
 * Label + control + helper + error with correct ARIA:
 * `<label htmlFor>`, `aria-describedby` -> helper and error ids,
 * `aria-invalid` when `error` is set. The error is `role="alert"`.
 *
 *   <FormField label="Email" error={errors.email} required>
 *     <Input name="email" type="email" autoComplete="email" />
 *   </FormField>
 */
export function FormField({
    label,
    helper,
    error,
    required,
    optional,
    id,
    className,
    children,
}: FormFieldProps) {
    const generatedId = useId();
    const localizedError = useLocalizedMessage(error);
    const controlId = id ?? generatedId;
    const helperId = helper ? `${controlId}-helper` : undefined;
    const errorId = error ? `${controlId}-error` : undefined;
    const describedBy = [errorId, helperId].filter(Boolean).join(' ') || undefined;

    const controlProps: FormFieldControlProps = {
        id: controlId,
        'aria-describedby': describedBy,
        'aria-invalid': error ? true : undefined,
        required: required || undefined,
    };

    const control =
        typeof children === 'function'
            ? children(controlProps)
            : isValidElement(children)
              ? cloneElement(children, controlProps)
              : children;

    return (
        <div className={cn('space-y-1.5', className)}>
            <Label htmlFor={controlId} required={required} optional={optional}>
                {label}
            </Label>
            {control}
            {helper ? (
                <p id={helperId} className="text-sm text-ink-muted">
                    {helper}
                </p>
            ) : null}
            {error ? (
                <p
                    id={errorId}
                    role="alert"
                    className="flex items-start gap-1.5 text-sm font-medium text-danger-fg"
                >
                    <CircleAlert
                        aria-hidden="true"
                        className="mt-1 size-4 shrink-0"
                    />
                    <span>{localizedError}</span>
                </p>
            ) : null}
        </div>
    );
}

export type FieldGroupProps = {
    legend: ReactNode;
    helper?: ReactNode;
    error?: ReactNode;
    className?: string;
    children: ReactNode;
};

/** `<fieldset><legend>` for checkbox / radio groups, with the same helper + error treatment. */
export function FieldGroup({
    legend,
    helper,
    error,
    className,
    children,
}: FieldGroupProps) {
    const id = useId();
    const localizedError = useLocalizedMessage(error);
    const helperId = helper ? `${id}-helper` : undefined;
    const errorId = error ? `${id}-error` : undefined;

    return (
        <fieldset
            aria-describedby={
                [errorId, helperId].filter(Boolean).join(' ') || undefined
            }
            className={cn('min-w-0 space-y-1', className)}
        >
            <legend className="mb-1 text-sm font-medium text-ink">{legend}</legend>
            {children}
            {helper ? (
                <p id={helperId} className="text-sm text-ink-muted">
                    {helper}
                </p>
            ) : null}
            {error ? (
                <p
                    id={errorId}
                    role="alert"
                    className="flex items-start gap-1.5 text-sm font-medium text-danger-fg"
                >
                    <CircleAlert
                        aria-hidden="true"
                        className="mt-1 size-4 shrink-0"
                    />
                    <span>{localizedError}</span>
                </p>
            ) : null}
        </fieldset>
    );
}
