import { ChevronLeft, ChevronRight, ImageOff, Maximize2 } from 'lucide-react';
import { usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import type { KeyboardEvent, PointerEvent } from 'react';
import { Dialog } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { listingPhotoStyle } from '@/lib/listingPhoto';
import { cn } from '@/lib/utils';
import type { DetailImage } from '@/types/discovery';

export type GalleryProps = {
    images: DetailImage[];
    title: string;
};

const SWIPE_THRESHOLD_PX = 50;

const arrowButton =
    'absolute top-1/2 z-10 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-surface/95 text-ink shadow-card hover:bg-surface';

/**
 * Photo gallery: main image, thumbnail strip, counter, arrow buttons, Left and
 * Right arrow keys, swipe on touch and a full-size dialog (focus trapped, Esc
 * closes). Only the first image loads eagerly; thumbnails are lazy. A live
 * region announces "Photo 2 of 8" to screen readers.
 * States: no images (labelled placeholder) / one image (no controls) / many.
 */
export function Gallery({ images, title }: GalleryProps) {
    const t = useT();
    const { locale } = useLocale();
    const { url } = usePage();
    const [index, setIndex] = useState(0);
    const [open, setOpen] = useState(false);
    const swipeStart = useRef<number | null>(null);

    if (images.length === 0) {
        return (
            <div className="flex aspect-[4/3] w-full flex-col items-center justify-center gap-2 rounded-card border border-line bg-surface-sunken text-ink-muted sm:aspect-[16/9]">
                <ImageOff aria-hidden="true" className="size-10" />
                <span className="text-base">{t('discovery.gallery.none')}</span>
            </div>
        );
    }

    const count = images.length;
    const current = images[Math.min(index, count - 1)];
    const move = (step: number) =>
        setIndex((value) => (value + step + count) % count);
    const counter = t('discovery.gallery.counter', {
        current: formatNumber(index + 1, locale),
        total: formatNumber(count, locale),
    });

    const onKeyDown = (event: KeyboardEvent) => {
        if (count < 2) {
            return;
        }

        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            move(-1);
        }

        if (event.key === 'ArrowRight') {
            event.preventDefault();
            move(1);
        }
    };

    const onPointerDown = (event: PointerEvent) => {
        swipeStart.current = event.clientX;
    };

    const onPointerUp = (event: PointerEvent) => {
        if (swipeStart.current === null || count < 2) {
            return;
        }

        const distance = event.clientX - swipeStart.current;

        swipeStart.current = null;

        if (Math.abs(distance) > SWIPE_THRESHOLD_PX) {
            move(distance < 0 ? 1 : -1);
        }
    };

    return (
        <div className="space-y-3">
            <div
                role="group"
                aria-roledescription="carousel"
                aria-label={t('discovery.gallery.label', { title })}
                tabIndex={0}
                onKeyDown={onKeyDown}
                onPointerDown={onPointerDown}
                onPointerUp={onPointerUp}
                className="relative aspect-[4/3] touch-pan-y overflow-hidden rounded-card border border-line bg-surface-sunken sm:aspect-[16/9]"
            >
                <img
                    key={current.id}
                    src={current.url}
                    alt={current.alt}
                    width={current.width ?? 1200}
                    height={current.height ?? 800}
                    loading={index === 0 ? 'eager' : 'lazy'}
                    decoding="async"
                    fetchPriority={index === 0 ? 'high' : undefined}
                    draggable={false}
                    data-listing-photo
                    style={
                        index === 0
                            ? listingPhotoStyle(url)
                            : { viewTransitionName: 'listing-photo' }
                    }
                    className="size-full object-cover"
                />

                <button
                    type="button"
                    onClick={() => setOpen(true)}
                    aria-label={t('discovery.gallery.enlarge')}
                    className="absolute inset-0 cursor-zoom-in focus-visible:outline-offset-[-4px]"
                />

                <span className="pointer-events-none absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-pill bg-navy-900/80 px-3 py-1 text-sm font-medium text-white tabular-nums">
                    <Maximize2 aria-hidden="true" className="size-4" />
                    {counter}
                </span>

                {count > 1 ? (
                    <>
                        <button
                            type="button"
                            onClick={() => move(-1)}
                            aria-label={t('discovery.gallery.previous')}
                            className={cn(arrowButton, 'left-3')}
                        >
                            <ChevronLeft
                                aria-hidden="true"
                                className="size-6"
                            />
                        </button>
                        <button
                            type="button"
                            onClick={() => move(1)}
                            aria-label={t('discovery.gallery.next')}
                            className={cn(arrowButton, 'right-3')}
                        >
                            <ChevronRight
                                aria-hidden="true"
                                className="size-6"
                            />
                        </button>
                    </>
                ) : null}
            </div>

            <p className="sr-only" role="status" aria-live="polite">
                {counter}
            </p>

            {count > 1 ? (
                <ul
                    aria-label={t('discovery.gallery.thumbnails')}
                    className="flex gap-2 overflow-x-auto pb-1"
                >
                    {images.map((image, position) => (
                        <li key={image.id} className="shrink-0">
                            <button
                                type="button"
                                onClick={() => setIndex(position)}
                                aria-label={t('discovery.gallery.show', {
                                    current: formatNumber(position + 1, locale),
                                })}
                                aria-current={
                                    position === index ? 'true' : undefined
                                }
                                className={cn(
                                    'block size-16 overflow-hidden rounded-control border-2 bg-surface-sunken sm:h-16 sm:w-24',
                                    position === index
                                        ? 'border-brand-600'
                                        : 'border-transparent opacity-80 hover:opacity-100',
                                )}
                            >
                                <img
                                    src={image.thumb_url}
                                    alt=""
                                    width={96}
                                    height={64}
                                    loading="lazy"
                                    decoding="async"
                                    className="size-full object-cover"
                                />
                            </button>
                        </li>
                    ))}
                </ul>
            ) : null}

            <Dialog
                open={open}
                onClose={() => setOpen(false)}
                title={title}
                hideTitle
                size="lg"
                className="max-w-5xl"
            >
                <div
                    onKeyDown={onKeyDown}
                    className="relative flex min-h-[40dvh] items-center justify-center bg-navy-900"
                >
                    <img
                        src={current.url}
                        alt={current.alt}
                        className="max-h-[70dvh] w-full object-contain"
                    />
                    {count > 1 ? (
                        <>
                            <button
                                type="button"
                                onClick={() => move(-1)}
                                aria-label={t('discovery.gallery.previous')}
                                className={cn(arrowButton, 'left-2')}
                            >
                                <ChevronLeft
                                    aria-hidden="true"
                                    className="size-6"
                                />
                            </button>
                            <button
                                type="button"
                                onClick={() => move(1)}
                                aria-label={t('discovery.gallery.next')}
                                className={cn(arrowButton, 'right-2')}
                            >
                                <ChevronRight
                                    aria-hidden="true"
                                    className="size-6"
                                />
                            </button>
                        </>
                    ) : null}
                </div>
                <p className="mt-3 text-center text-sm text-ink-muted tabular-nums">
                    {counter}
                </p>
            </Dialog>
        </div>
    );
}
