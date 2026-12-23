import { CircleAlert } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';

export type ErrorSummaryProps = {
    errors: Record<string, string>;
    /** Form fields by error key: the control id and its visible label. */
    fields: Record<string, { id: string; label: string }>;
};

/**
 * "Fix these to continue" box above a form. Focused when errors appear, each
 * field error links to its control, and errors without a field (throttle,
 * expired form) are listed as plain messages.
 */
export function ErrorSummary({ errors, fields }: ErrorSummaryProps) {
    const t = useT();
    const { locale } = useLocale();
    const ref = useRef<HTMLDivElement>(null);
    const entries = Object.entries(errors);
    const signature = entries.map(([key]) => key).join('|');

    useEffect(() => {
        if (signature !== '') {
            ref.current?.focus();
        }
    }, [signature]);

    if (entries.length === 0) {
        return null;
    }

    return (
        <div
            ref={ref}
            tabIndex={-1}
            role="alert"
            className="rounded-card border border-danger-border bg-danger-bg p-4 text-danger-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger-solid"
        >
            <p className="flex items-center gap-2 text-base font-semibold">
                <CircleAlert aria-hidden="true" className="size-5 shrink-0" />
                {t('support.errors.title')}
            </p>
            <ul className="mt-2 list-disc space-y-1 ps-6 text-base">
                {entries.map(([key, message]) => {
                    const field = fields[key];
                    const text = localizeDigits(message, locale);

                    return (
                        <li key={key}>
                            {field ? (
                                <a
                                    href={`#${field.id}`}
                                    className="underline underline-offset-4"
                                >
                                    {text}
                                </a>
                            ) : (
                                text
                            )}
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
