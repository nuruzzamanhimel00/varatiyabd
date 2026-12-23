import { FileText, ImageIcon, X } from 'lucide-react';
import { useId, useState } from 'react';
import type { ChangeEvent } from 'react';
import { FormField } from '@/components/ui/FormField';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import { ACCEPTED_TYPES, formatFileSize, isAcceptedFile } from './format';

export type FileFieldProps = {
    label: string;
    helper?: string;
    /** Server validation message(s) for this field. */
    error?: string;
    files: File[];
    onChange: (files: File[]) => void;
    /** Maximum number of files (1 = single-file field). */
    maxCount: number;
    maxKb: number;
    disabled?: boolean;
    id?: string;
};

const input =
    'block w-full min-h-11 cursor-pointer rounded-control border border-line-strong bg-surface text-base text-ink ' +
    'file:mr-3 file:min-h-11 file:cursor-pointer file:border-0 file:bg-brand-100 file:px-4 file:py-2 file:text-base file:font-semibold file:text-brand-800 hover:file:bg-brand-200 ' +
    'focus-visible:border-brand-600 focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-brand-600 ' +
    'aria-[invalid=true]:border-danger-solid disabled:cursor-not-allowed disabled:opacity-60';

/**
 * Accessible file picker: a real `<input type="file">` bound to a visible
 * label, a list of the chosen files (each with a labelled remove button) and
 * client-side checks for count, size and type. The server still validates the
 * file content. Choosing again adds to the list instead of replacing it.
 */
export function FileField({
    label,
    helper,
    error,
    files,
    onChange,
    maxCount,
    maxKb,
    disabled,
    id,
}: FileFieldProps) {
    const t = useT();
    const { locale } = useLocale();
    const listId = useId();
    const [localError, setLocalError] = useState<string | null>(null);
    const single = maxCount === 1;

    const handleChange = (event: ChangeEvent<HTMLInputElement>) => {
        const picked = Array.from(event.target.files ?? []);

        event.target.value = '';

        if (picked.length === 0) {
            return;
        }

        const next = single ? [] : [...files];
        let problem: string | null = null;

        for (const file of picked) {
            if (!isAcceptedFile(file)) {
                problem = t('support.files.badType', { name: file.name });
            } else if (file.size > maxKb * 1024) {
                problem = t('support.files.tooBig', { name: file.name });
            } else if (next.length >= maxCount) {
                problem = t('support.files.tooMany', { max: maxCount });
            } else {
                next.push(file);
            }
        }

        setLocalError(problem);
        onChange(next);
    };

    const remove = (index: number) => {
        setLocalError(null);
        onChange(files.filter((_, position) => position !== index));
    };

    return (
        <div>
            <FormField
                id={id}
                label={label}
                optional
                helper={helper}
                error={localError ?? error}
            >
                {(control) => (
                    <input
                        {...control}
                        type="file"
                        accept={ACCEPTED_TYPES}
                        multiple={!single}
                        disabled={disabled}
                        onChange={handleChange}
                        className={input}
                    />
                )}
            </FormField>
            {files.length > 0 ? (
                <ul
                    id={listId}
                    aria-label={t('support.files.selected')}
                    className="mt-2 space-y-2"
                >
                    {files.map((file, index) => (
                        <li
                            key={`${file.name}-${file.size}-${index}`}
                            className="flex items-center gap-3 rounded-control border border-line bg-surface-muted py-1 pr-1 pl-3"
                        >
                            {file.type === 'application/pdf' ? (
                                <FileText
                                    aria-hidden="true"
                                    className="size-5 shrink-0 text-ink-muted"
                                />
                            ) : (
                                <ImageIcon
                                    aria-hidden="true"
                                    className="size-5 shrink-0 text-ink-muted"
                                />
                            )}
                            <span className="min-w-0 flex-1 text-base break-all text-ink">
                                {file.name}
                                <span className="ml-2 text-sm whitespace-nowrap text-ink-muted">
                                    {formatFileSize(file.size, locale)}
                                </span>
                            </span>
                            <button
                                type="button"
                                onClick={() => remove(index)}
                                aria-label={t('support.files.remove', {
                                    name: file.name,
                                })}
                                className={cn(
                                    'inline-flex size-11 shrink-0 items-center justify-center rounded-full text-ink-muted transition-colors',
                                    'hover:bg-surface-sunken hover:text-ink',
                                )}
                            >
                                <X aria-hidden="true" className="size-5" />
                            </button>
                        </li>
                    ))}
                </ul>
            ) : null}
        </div>
    );
}
