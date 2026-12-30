import { ArrowLeft, ArrowRight, Pointer, X } from 'lucide-react';
import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/Button';
import { useT } from '@/hooks/useT';
import { tour, useTour } from '@/hooks/useTour';
import { prefersReducedMotion } from '@/lib/motion';
import { chaptersOf, holeFor, holePath, placeCard, placeOf } from '@/lib/tour';
import type { Box } from '@/lib/tour';
import { cn } from '@/lib/utils';
import { TourLane } from './TourLane';

const NARROW = '(max-width: 767px)';
const HEADER = 64;
const GAP = 12;
const PATIENCE = 2500;
const FOCUSABLE =
    'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex="0"]';

/** The part with this name that is on screen; the same name may be on a phone-only twin. */
function findTarget(name: string): HTMLElement | null {
    for (const element of document.querySelectorAll<HTMLElement>(
        `[data-tour~="${name}"]`,
    )) {
        const { width, height } = element.getBoundingClientRect();

        if (width > 0 && height > 0) {
            return element;
        }
    }

    return null;
}

/** Scroll the part into the free space: under the header and above the card, unless that fits beside it. */
function bringIntoView(target: HTMLElement, card: HTMLElement | null): void {
    const box = target.getBoundingClientRect();
    const beside =
        !window.matchMedia(NARROW).matches &&
        window.innerWidth - box.width > (card?.offsetWidth ?? 0) * 2;
    const top = HEADER + 16;
    const bottom =
        window.innerHeight - 16 - (beside ? 0 : (card?.offsetHeight ?? 0) + 16);

    if (
        target.closest('header') ||
        (box.top >= HEADER && box.bottom <= bottom)
    ) {
        return;
    }

    const spare = bottom - top - box.height;

    window.scrollTo({
        top: window.scrollY + box.top - top - Math.max(0, spare / 2),
        behavior: prefersReducedMotion() ? 'auto' : 'smooth',
    });
}

const usable = (root: ParentNode | null | undefined) =>
    [...(root?.querySelectorAll<HTMLElement>(FOCUSABLE) ?? [])].filter(
        (element) => element.getClientRects().length > 0,
    );

/**
 * One stop: everything but the current part goes dark and the card stands next to it. The
 * light and the card are moved by one frame loop straight on the elements: they glide to a new
 * part and then stick to it while the page scrolls or changes.
 */
export function TourStage() {
    const t = useT();
    const { url } = usePage();
    const { stops, stop: stopId } = useTour();
    const stop = stops.find(({ id }) => id === stopId) ?? stops[0];
    const here = !stop.page || placeOf(url) === stop.page;

    const shade = useRef<HTMLDivElement>(null);
    const ring = useRef<HTMLDivElement>(null);
    const card = useRef<HTMLDivElement>(null);
    const heading = useRef<HTMLHeadingElement>(null);
    /** The light's box now; null before the first stop, then it opens from the middle. */
    const light = useRef<(Box & { cardX: number; cardY: number }) | null>(null);
    const [foundId, setFoundId] = useState<string | null>(null);
    const found = foundId === stop.id && here;

    useEffect(() => {
        if (!here) {
            return;
        }

        const still = prefersReducedMotion();
        const narrow = window.matchMedia(NARROW);
        const since = performance.now();
        let last = since;
        let target: HTMLElement | null = null;
        let settled = false;
        const timers: number[] = [];
        let frame = requestAnimationFrame(function follow(now) {
            frame = requestAnimationFrame(follow);

            if (!target?.isConnected) {
                target = findTarget(stop.target);

                if (!target) {
                    if (now - since > (stop.patience ?? PATIENCE)) {
                        cancelAnimationFrame(frame);
                        tour.miss();
                    }

                    return;
                }

                setFoundId(stop.id);
                bringIntoView(target, card.current);

                // After a page change the router moves focus to the page's heading and glides to
                // the top, which can swallow the first scroll.
                if (now - since < PATIENCE) {
                    const part = target;

                    timers.push(
                        window.setTimeout(
                            () =>
                                heading.current?.focus({ preventScroll: true }),
                            150,
                        ),
                        window.setTimeout(
                            () => bringIntoView(part, card.current),
                            700,
                        ),
                    );
                }
            }

            if (!shade.current || !ring.current || !card.current) {
                return;
            }

            const view = {
                width: document.documentElement.clientWidth,
                height: window.innerHeight,
            };
            const size = {
                width: card.current.offsetWidth,
                height: card.current.offsetHeight,
            };
            const hole = holeFor(target.getBoundingClientRect(), {
                width: view.width,
                // On a phone the card takes the lower part of the window.
                height: view.height - (narrow.matches ? size.height + GAP : 0),
            });
            const spot = placeCard(hole, size, view, narrow.matches);
            const goal = { ...hole, cardX: spot.x, cardY: spot.y };
            const from = (light.current ??= {
                x: view.width / 2,
                y: view.height / 2,
                width: 0,
                height: 0,
                cardX: spot.x,
                cardY: spot.y + 40,
            });
            const pull =
                still || settled ? 1 : 1 - Math.exp(-(now - last) / 110);
            last = now;

            let left = 0;
            const box = { ...from };

            for (const key of Object.keys(goal) as (keyof typeof goal)[]) {
                left = Math.max(left, Math.abs(goal[key] - from[key]));
                box[key] = from[key] + (goal[key] - from[key]) * pull;
            }

            settled ||= left < 0.5;
            light.current = box;

            shade.current.style.clipPath = holePath(box, view);
            ring.current.style.transform = `translate(${box.x}px, ${box.y}px)`;
            ring.current.style.width = `${box.width}px`;
            ring.current.style.height = `${box.height}px`;
            card.current.style.transform = `translate(${box.cardX}px, ${box.cardY}px)`;
        });

        return () => {
            cancelAnimationFrame(frame);
            timers.forEach((timer) => window.clearTimeout(timer));
        };
    }, [stop, here]);

    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            // A dialog opened from the lit-up part (filters on a phone) has the keyboard.
            if (document.querySelector('dialog[open]')) {
                return;
            }

            const target = event.target as HTMLElement;

            if (event.key === 'Escape') {
                tour.pause();
            } else if (event.key === 'Tab') {
                const ring = [
                    ...usable(card.current),
                    ...(stop.touch ? usable(findTarget(stop.target)) : []),
                ];
                const at = ring.indexOf(target);

                if (ring.length > 0) {
                    event.preventDefault();
                    ring[
                        (at + (event.shiftKey ? -1 : 1) + ring.length) %
                            ring.length
                    ]?.focus();
                }
            } else if (
                found &&
                (target === document.body || card.current?.contains(target))
            ) {
                if (event.key === 'ArrowRight') {
                    tour.next();
                } else if (event.key === 'ArrowLeft') {
                    tour.previous();
                }
            }
        };

        document.addEventListener('keydown', onKeyDown);

        return () => document.removeEventListener('keydown', onKeyDown);
    }, [stop, found]);

    const chapters = chaptersOf(stops);
    const current = chapters.indexOf(stop.chapter) + 1;
    const total = chapters.length;

    return (
        <div className="pointer-events-none fixed inset-0 z-60 animate-light overflow-hidden">
            <div
                ref={shade}
                aria-hidden="true"
                className="pointer-events-auto absolute inset-0 bg-navy-900/65 lg:backdrop-blur-[3px]"
            />
            <div
                ref={ring}
                aria-hidden="true"
                className={cn(
                    'absolute top-0 left-0 rounded-[14px]',
                    !stop.touch && 'pointer-events-auto',
                )}
            >
                <span className="absolute inset-0 rounded-[14px] ring-3 ring-paint-glow" />
                <span
                    key={stop.id}
                    className="absolute -inset-1 animate-halo rounded-[18px] opacity-0 ring-8 ring-paint-glow"
                />
            </div>
            <div
                ref={card}
                role="dialog"
                aria-labelledby="tour-title"
                aria-describedby="tour-body"
                aria-busy={!found}
                className="pointer-events-auto absolute top-0 left-0 max-h-[calc(100dvh-2rem)] w-[calc(100%-1rem)] overflow-y-auto overscroll-contain rounded-sheet bg-surface p-4 text-ink shadow-overlay sm:p-5 md:w-96"
            >
                <div className="flex items-center justify-between gap-3">
                    <p className="text-sm font-semibold text-brand-700">
                        {t('tour.step', { current, total })}
                    </p>
                    <button
                        type="button"
                        onClick={tour.pause}
                        aria-label={t('tour.close')}
                        className="-my-2 -mr-2 inline-flex size-11 shrink-0 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink"
                    >
                        <X aria-hidden="true" className="size-5" />
                    </button>
                </div>
                <div key={stop.id} className="animate-slide-in">
                    <h2
                        ref={heading}
                        id="tour-title"
                        tabIndex={-1}
                        className="mt-1 text-xl font-bold focus:outline-none"
                    >
                        {t(`tour.stop.${stop.id}.title`)}
                    </h2>
                    <p
                        id="tour-body"
                        className="mt-1 text-base leading-7 text-ink-muted"
                    >
                        {t(`tour.stop.${stop.id}.body`)}
                    </p>
                    {stop.touch ? (
                        <p className="mt-2 flex items-start gap-2 text-sm font-medium text-brand-800">
                            <Pointer
                                aria-hidden="true"
                                className="mt-0.5 size-5 shrink-0 animate-nudge"
                                style={{ animationDelay: '900ms' }}
                            />
                            {t(`tour.stop.${stop.id}.try`)}
                        </p>
                    ) : null}
                </div>
                <TourLane current={current} total={total} className="mt-3" />
                <div className="mt-4 flex items-center gap-2">
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={tour.skip}
                        className="-ml-2 px-3"
                    >
                        {t('tour.skip')}
                    </Button>
                    <Button
                        variant="outline"
                        size="icon"
                        onClick={tour.previous}
                        aria-label={t('tour.previous')}
                        title={t('tour.previous')}
                        className="ml-auto shrink-0"
                    >
                        <ArrowLeft aria-hidden="true" className="size-5" />
                    </Button>
                    <Button
                        onClick={tour.next}
                        loading={!found}
                        trailingIcon={
                            <ArrowRight
                                aria-hidden="true"
                                className="size-5 transition-transform group-hover:translate-x-1"
                            />
                        }
                        className="group"
                    >
                        {t('tour.next')}
                    </Button>
                </div>
            </div>
        </div>
    );
}
