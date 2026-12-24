import { Layers } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import type { MapStyleId } from '@/types/map';

/** Small colour impressions of each style, so the menu can be scanned without reading. */
const SWATCH: Record<MapStyleId, string> = {
    street: 'bg-[linear-gradient(135deg,#f8f4f0_45%,#fc8_45%_55%,#d8e8c8_55%)]',
    light: 'bg-[linear-gradient(135deg,#f2f3f0_45%,#ffffff_45%_55%,#dfe3e6_55%)]',
    dark: 'bg-[linear-gradient(135deg,#0c0c0c_45%,#3a3a3a_45%_55%,#1b1b1d_55%)]',
    '3d': 'bg-[linear-gradient(160deg,#d9d2c9_50%,#a89f94_50%)]',
    standard:
        'bg-[linear-gradient(135deg,#f2efe9_45%,#e892a2_45%_55%,#aad3df_55%)]',
    satellite:
        'bg-[linear-gradient(135deg,#46543a_45%,#8b8577_45%_55%,#2f3f33_55%)]',
};

export type StyleSwitcherProps = {
    styles: MapStyleId[];
    value: MapStyleId;
    onChange: (id: MapStyleId) => void;
    className?: string;
};

/** "Layers" button that opens the list of map styles. */
export function StyleSwitcher({
    styles,
    value,
    onChange,
    className,
}: StyleSwitcherProps) {
    const t = useT();
    const id = useId();
    const [open, setOpen] = useState(false);
    const root = useRef<HTMLDivElement>(null);
    const trigger = useRef<HTMLButtonElement>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        const onPointer = (event: PointerEvent) => {
            if (!root.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
                trigger.current?.focus();
            }
        };

        document.addEventListener('pointerdown', onPointer);
        document.addEventListener('keydown', onKey);

        return () => {
            document.removeEventListener('pointerdown', onPointer);
            document.removeEventListener('keydown', onKey);
        };
    }, [open]);

    if (styles.length < 2) {
        return null;
    }

    return (
        <div
            ref={root}
            className={cn('absolute bottom-10 left-3 z-10', className)}
        >
            {open ? (
                <fieldset
                    id={id}
                    className="absolute bottom-full left-0 mb-2 w-56 rounded-card border border-line bg-surface p-2 shadow-raised"
                >
                    <legend className="sr-only">{t('map.layers')}</legend>
                    {styles.map((style) => (
                        <label
                            key={style}
                            className={cn(
                                'flex min-h-11 cursor-pointer items-center gap-3 rounded-control px-2 text-base text-ink has-focus-visible:outline-2 has-focus-visible:outline-brand-600',
                                style === value
                                    ? 'bg-brand-50 font-semibold text-brand-800'
                                    : 'hover:bg-surface-sunken',
                            )}
                        >
                            <input
                                type="radio"
                                name={id}
                                value={style}
                                checked={style === value}
                                onChange={() => onChange(style)}
                                className="sr-only"
                            />
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'size-8 shrink-0 rounded-control border',
                                    SWATCH[style],
                                    style === value
                                        ? 'border-brand-600'
                                        : 'border-line-strong',
                                )}
                            />
                            {t(`map.style.${style}`)}
                        </label>
                    ))}
                </fieldset>
            ) : null}
            <button
                ref={trigger}
                type="button"
                aria-expanded={open}
                aria-controls={open ? id : undefined}
                onClick={() => setOpen((value) => !value)}
                className="inline-flex min-h-11 items-center gap-2 rounded-control border border-line bg-surface px-3 text-sm font-semibold text-ink shadow-card hover:bg-surface-sunken"
            >
                <Layers aria-hidden="true" className="size-5 text-brand-700" />
                {t(`map.style.${value}`)}
                <span className="sr-only"> - {t('map.layers')}</span>
            </button>
        </div>
    );
}
