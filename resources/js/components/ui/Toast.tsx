import { usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck, Info, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { useT } from '@/hooks/useT';

export type ToastTone = 'success' | 'error' | 'info';

const tones: Record<ToastTone, { box: string; icon: ReactNode; labelKey: string }> = {
    success: {
        box: 'border-success-border bg-success-bg text-success-fg',
        icon: <CircleCheck aria-hidden="true" className="size-5" />,
        labelKey: 'alert.success',
    },
    error: {
        box: 'border-danger-border bg-danger-bg text-danger-fg',
        icon: <CircleAlert aria-hidden="true" className="size-5" />,
        labelKey: 'alert.error',
    },
    info: {
        box: 'border-info-border bg-info-bg text-info-fg',
        icon: <Info aria-hidden="true" className="size-5" />,
        labelKey: 'alert.info',
    },
};

export type ToastProps = {
    tone?: ToastTone;
    children: ReactNode;
    onDismiss: () => void;
    /** Auto-dismiss delay in ms (min 6000). Default: 6s, errors never. Pass 0 to keep it until dismissed. */
    duration?: number;
};

/**
 * One toast. `error` is `role="alert"`, the rest `role="status"`.
 * Auto-dismisses after >= 6s; the timer pauses on hover and while focus is
 * inside, and a labelled close button is always present.
 * States: visible / paused (hover, focus) / dismissed.
 */
export function Toast({
    tone = 'info',
    children,
    onDismiss,
    duration,
}: ToastProps) {
    const t = useT();
    const [paused, setPaused] = useState(false);
    const dismissRef = useRef(onDismiss);

    useEffect(() => {
        dismissRef.current = onDismiss;
    }, [onDismiss]);

    useEffect(() => {
        // Errors stay until dismissed; success / info close after >= 6s.
        const delay = duration ?? (tone === 'error' ? 0 : 6000);

        if (paused || delay <= 0) {
            return;
        }

        const timer = window.setTimeout(
            () => dismissRef.current(),
            Math.max(delay, 6000),
        );

        return () => window.clearTimeout(timer);
    }, [paused, duration, tone]);

    const { box, icon, labelKey } = tones[tone];

    return (
        <div
            role={tone === 'error' ? 'alert' : 'status'}
            onMouseEnter={() => setPaused(true)}
            onMouseLeave={() => setPaused(false)}
            onFocus={() => setPaused(true)}
            onBlur={() => setPaused(false)}
            className={cn(
                'pointer-events-auto flex w-full items-start gap-3 rounded-card border px-4 py-3 shadow-raised',
                box,
            )}
        >
            <span className="mt-0.5 shrink-0">{icon}</span>
            <p className="min-w-0 flex-1 text-base font-medium">
                <span className="sr-only">{t(labelKey)}: </span>
                {children}
            </p>
            <button
                type="button"
                onClick={onDismiss}
                aria-label={t('common.close')}
                className="-my-2 -mr-2 inline-flex size-11 shrink-0 items-center justify-center rounded-full transition-colors hover:bg-black/5"
            >
                <X aria-hidden="true" className="size-5" />
            </button>
        </div>
    );
}

type FlashItem = { id: number; tone: ToastTone; message: string };

let nextFlashId = 1;

function asText(value: unknown): string | null {
    return typeof value === 'string' && value.trim() !== '' ? value : null;
}

/**
 * Turns Inertia flash data (`props.flash.{success,error,info}`, and Inertia
 * v3's native `page.flash`) into toasts. Mount once per layout.
 * Toasts stack in a fixed region at the bottom (full width on phones,
 * bottom-right on larger screens) so they never cover the header.
 */
export function FlashToasts({
    aboveBottomNav = false,
}: {
    /** Lift the stack above a fixed mobile bottom navigation (hidden from `lg`). */
    aboveBottomNav?: boolean;
}) {
    const page = usePage();
    const sharedFlash = page.props.flash;
    const nativeFlash = (page as { flash?: Record<string, unknown> }).flash;
    const [items, setItems] = useState<FlashItem[]>([]);

    useEffect(() => {
        const incoming: FlashItem[] = [];
        const sources: [ToastTone, unknown][] = [
            ['success', sharedFlash?.success ?? nativeFlash?.success],
            ['error', sharedFlash?.error ?? nativeFlash?.error],
            ['info', sharedFlash?.info ?? nativeFlash?.info],
        ];

        for (const [tone, value] of sources) {
            const message = asText(value);

            if (message) {
                incoming.push({ id: nextFlashId++, tone, message });
            }
        }

        if (incoming.length > 0) {
            // Flash arrives from the server with a navigation: sync it into local, dismissible state.
            // eslint-disable-next-line react-hooks/set-state-in-effect
            setItems((current) => [...current, ...incoming]);
        }
    }, [sharedFlash, nativeFlash]);

    if (items.length === 0) {
        return null;
    }

    return (
        <div
            className={cn(
                'pointer-events-none fixed inset-x-0 z-[60] flex flex-col gap-2 p-4 sm:inset-x-auto sm:right-4 sm:w-96',
                aboveBottomNav
                    ? 'bottom-[calc(6.5rem+env(safe-area-inset-bottom))] sm:top-20 sm:bottom-auto'
                    : 'pb-safe bottom-0 sm:top-20 sm:bottom-auto',
            )}
        >
            {items.map((item) => (
                <Toast
                    key={item.id}
                    tone={item.tone}
                    onDismiss={() =>
                        setItems((current) =>
                            current.filter((entry) => entry.id !== item.id),
                        )
                    }
                >
                    {item.message}
                </Toast>
            ))}
        </div>
    );
}
