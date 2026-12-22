import { X } from 'lucide-react';
import { useEffect, useId, useRef } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { useT } from '@/hooks/useT';

export type DialogPlacement = 'center' | 'bottom' | 'left';

export type DialogProps = {
    open: boolean;
    onClose: () => void;
    title: ReactNode;
    description?: ReactNode;
    children?: ReactNode;
    /** Action row (buttons). Put the safe action first in DOM order. */
    footer?: ReactNode;
    /** `center` modal, `bottom` sheet (mobile filters), `left` drawer (mobile nav). */
    placement?: DialogPlacement;
    size?: 'sm' | 'md' | 'lg';
    /** When false, Esc and a backdrop click do nothing (use for in-flight actions). */
    dismissible?: boolean;
    /** Visually hide the title (it stays the accessible name). */
    hideTitle?: boolean;
    /** `dark` = navy surface (admin drawer). */
    tone?: 'light' | 'dark';
    className?: string;
};

const placements: Record<DialogPlacement, string> = {
    center: 'm-auto w-[calc(100%-2rem)] rounded-sheet',
    bottom:
        'mx-auto mt-auto mb-0 w-full max-w-none rounded-t-sheet rounded-b-none sm:mb-auto sm:w-[calc(100%-2rem)] sm:rounded-sheet',
    left: 'mr-auto ml-0 my-0 h-dvh max-h-none w-80 max-w-[85vw] rounded-none',
};

const sizes = { sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-2xl' } as const;

/**
 * Accessible modal built on the native `<dialog>`:
 * focus is trapped (the page behind is inert), Esc closes, the backdrop is
 * clickable, and focus returns to the opener on close. The title is the
 * accessible name (`aria-labelledby`). Mark an element `data-autofocus` to
 * choose the initially focused control (do this on Cancel in destructive
 * confirms). Body scroll is locked while open.
 * States: closed (unmounted content) / open; `dismissible={false}` while busy.
 */
export function Dialog({
    open,
    onClose,
    title,
    description,
    children,
    footer,
    placement = 'center',
    size = 'md',
    dismissible = true,
    hideTitle = false,
    tone = 'light',
    className,
}: DialogProps) {
    const dark = tone === 'dark';
    const t = useT();
    const ref = useRef<HTMLDialogElement>(null);
    const titleId = useId();
    const descriptionId = useId();

    useEffect(() => {
        const element = ref.current;

        if (!element) {
            return;
        }

        if (open && !element.open) {
            element.showModal();
            element.querySelector<HTMLElement>('[data-autofocus]')?.focus();
        }

        if (!open && element.open) {
            element.close();
        }
    }, [open]);

    useEffect(() => {
        if (!open) {
            return;
        }

        const previous = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        return () => {
            document.body.style.overflow = previous;
        };
    }, [open]);

    return (
        <dialog
            ref={ref}
            aria-labelledby={titleId}
            aria-describedby={description ? descriptionId : undefined}
            onCancel={(event) => {
                if (!dismissible) {
                    event.preventDefault();
                }
            }}
            onClose={() => {
                if (open) {
                    onClose();
                }
            }}
            onClick={(event) => {
                // The dialog has no padding, so a click on it itself is a backdrop click.
                if (dismissible && event.target === event.currentTarget) {
                    onClose();
                }
            }}
            className={cn(
                'overflow-hidden p-0 shadow-overlay backdrop:overscroll-contain',
                dark ? 'bg-navy-900 text-white' : 'bg-surface text-ink',
                placements[placement],
                placement !== 'left' && sizes[size],
                className,
            )}
        >
            {open ? (
                <div
                    className={cn(
                        'flex max-h-[calc(100dvh-2rem)] flex-col overscroll-contain',
                        placement === 'left' && 'h-dvh max-h-none',
                    )}
                >
                    <div className="flex items-start justify-between gap-3 px-5 pt-5 pb-3">
                        <div className="min-w-0">
                            <h2
                                id={titleId}
                                className={cn(
                                    'text-xl font-semibold',
                                    dark ? 'text-white' : 'text-ink',
                                    hideTitle && 'sr-only',
                                )}
                            >
                                {title}
                            </h2>
                            {description ? (
                                <p
                                    id={descriptionId}
                                    className={cn('mt-1 text-base', dark ? 'text-slate-300' : 'text-ink-muted')}
                                >
                                    {description}
                                </p>
                            ) : null}
                        </div>
                        {dismissible ? (
                            <button
                                type="button"
                                onClick={onClose}
                                aria-label={t('common.close')}
                                className={cn(
                                    '-mt-1 -mr-2 inline-flex size-11 shrink-0 items-center justify-center rounded-full transition-colors',
                                    dark
                                        ? 'text-slate-300 hover:bg-white/10 hover:text-white focus-visible:outline-white'
                                        : 'text-ink-muted hover:bg-surface-sunken hover:text-ink',
                                )}
                            >
                                <X aria-hidden="true" className="size-5" />
                            </button>
                        ) : null}
                    </div>
                    <div className="min-h-0 flex-1 overflow-y-auto px-5 pb-5">
                        {children}
                    </div>
                    {footer ? (
                        <div className="flex flex-wrap items-center justify-end gap-3 border-t border-line bg-surface-muted px-5 py-4">
                            {footer}
                        </div>
                    ) : null}
                </div>
            ) : null}
        </dialog>
    );
}
