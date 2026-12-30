import { X } from 'lucide-react';
import { useEffect, useRef } from 'react';
import type { ReactNode } from 'react';
import { Street } from '@/components/art/Street';
import { useT } from '@/hooks/useT';

/**
 * A full-window screen of the tour (welcome and end): dusk over the drawn street. Built on the
 * native `<dialog>`, so focus stays inside, the page behind is inert and Escape closes it.
 */
export function TourScreen({
    titleId,
    onClose,
    children,
}: {
    titleId: string;
    onClose: () => void;
    children: ReactNode;
}) {
    const t = useT();
    const ref = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const dialog = ref.current;
        const overflow = document.body.style.overflow;

        dialog?.showModal();
        document.getElementById(titleId)?.focus();
        document.body.style.overflow = 'hidden';

        return () => {
            dialog?.close();
            document.body.style.overflow = overflow;
        };
    }, [titleId]);

    return (
        <dialog
            ref={ref}
            aria-labelledby={titleId}
            onCancel={(event) => {
                event.preventDefault();
                onClose();
            }}
            className="tour-sky m-0 h-dvh max-h-none w-screen max-w-none animate-light overflow-x-hidden overflow-y-auto p-0 text-white backdrop:bg-transparent"
        >
            <div className="relative isolate flex min-h-full flex-col">
                <button
                    type="button"
                    onClick={onClose}
                    aria-label={t('common.close')}
                    className="absolute top-3 right-3 z-10 inline-flex size-11 items-center justify-center rounded-full bg-navy-900/60 text-white transition-colors hover:bg-navy-900 focus-visible:outline-white"
                >
                    <X aria-hidden="true" className="size-5" />
                </button>
                <div className="mx-auto flex w-full max-w-page flex-1 items-center px-5 pt-16 pb-6 sm:px-6 lg:px-8">
                    {children}
                </div>
                {/* Two rows on a wide window: one alone would be taller than the text leaves room for. */}
                <div className="mx-auto flex w-full max-w-page shrink-0 items-end gap-1 px-2 sm:px-6">
                    <Street className="min-w-0 flex-1" />
                    <Street className="hidden min-w-0 flex-1 -scale-x-100 lg:flex" />
                </div>
                <div
                    aria-hidden="true"
                    className="h-3 shrink-0 bg-navy-900 sm:h-5"
                />
            </div>
        </dialog>
    );
}
