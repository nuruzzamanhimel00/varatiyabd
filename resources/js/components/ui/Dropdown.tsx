import { router } from '@inertiajs/react';
import { useEffect, useId, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type DropdownProps = {
    /** Content of the toggle button (icon, avatar, text). */
    trigger: ReactNode;
    /** Accessible name of the toggle button. */
    label: string;
    /** Panel content (links, buttons). Call `close` after an action if needed. */
    children: ReactNode | ((close: () => void) => ReactNode);
    align?: 'left' | 'right';
    triggerClassName?: string;
    panelClassName?: string;
};

/**
 * Disclosure popover (button + panel), not an ARIA `menu`: contents are plain
 * links/buttons reachable with Tab. Esc closes and returns focus to the
 * button, a click outside or tabbing away closes it.
 * States: closed / open (`aria-expanded`); trigger has hover + focus-visible.
 */
export function Dropdown({
    trigger,
    label,
    children,
    align = 'right',
    triggerClassName,
    panelClassName,
}: DropdownProps) {
    const [open, setOpen] = useState(false);
    const rootRef = useRef<HTMLDivElement>(null);
    const buttonRef = useRef<HTMLButtonElement>(null);
    const panelId = useId();

    useEffect(() => {
        if (!open) {
            return;
        }

        const onPointerDown = (event: PointerEvent) => {
            if (!rootRef.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
                buttonRef.current?.focus();
            }
        };

        document.addEventListener('pointerdown', onPointerDown);
        document.addEventListener('keydown', onKeyDown);
        const removeNavigateListener = router.on('navigate', () =>
            setOpen(false),
        );

        return () => {
            removeNavigateListener();
            document.removeEventListener('pointerdown', onPointerDown);
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [open]);

    const close = () => setOpen(false);

    return (
        <div
            ref={rootRef}
            className="relative"
            onBlur={(event) => {
                if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
                    setOpen(false);
                }
            }}
        >
            <button
                ref={buttonRef}
                type="button"
                aria-expanded={open}
                aria-controls={open ? panelId : undefined}
                aria-label={label}
                onClick={() => setOpen((value) => !value)}
                className={cn(
                    'inline-flex min-h-11 items-center gap-2 rounded-pill px-2 text-ink transition-colors hover:bg-surface-sunken',
                    triggerClassName,
                )}
            >
                {trigger}
            </button>
            {open ? (
                <div
                    id={panelId}
                    className={cn(
                        'absolute z-50 mt-2 min-w-56 rounded-card border border-line bg-surface p-1.5 shadow-raised',
                        align === 'right' ? 'right-0' : 'left-0',
                        panelClassName,
                    )}
                >
                    {typeof children === 'function' ? children(close) : children}
                </div>
            ) : null}
        </div>
    );
}
