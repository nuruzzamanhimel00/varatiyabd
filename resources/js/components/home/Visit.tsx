import { Check } from 'lucide-react';
import { useId, useState } from 'react';
import { ROOM_SPOTS, Room } from '@/components/art/Room';
import { ButtonLink } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import { cn } from '@/lib/utils';
import type { RoomSpot, VisitSectionData } from '@/types/home';

const isSpot = (name: string | null): name is RoomSpot =>
    name !== null && name in ROOM_SPOTS;

/**
 * What to check when viewing a home. Things in the drawn room and the list beside it are the
 * same checklist: pressing either one ticks it and sets the thing going. Every tip is readable
 * from the start; the last tick stamps the room.
 */
export function Visit({
    section,
    showButton = true,
}: {
    section: VisitSectionData;
    /** Off on the safety page, where the button leads. */
    showButton?: boolean;
}) {
    const t = useT();
    const { locale } = useLocale();
    const listId = useId();
    const [done, setDone] = useState<ReadonlySet<number>>(new Set());
    const { items } = section;
    const complete = done.size === items.length;

    const toggle = (index: number) =>
        setDone((current) => {
            const next = new Set(current);

            if (!next.delete(index)) {
                next.add(index);
            }

            return next;
        });

    const working = new Set([...done].map((index) => items[index].icon ?? ''));

    return (
        <section
            aria-labelledby="home-visit"
            className="border-y border-line bg-surface"
        >
            <div className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8 lg:py-section-lg">
                <h2
                    id="home-visit"
                    className="max-w-2xl text-2xl font-bold text-ink md:text-3xl"
                >
                    {section.title}
                </h2>
                <p className="mt-2 max-w-2xl text-base text-ink-muted md:text-lg">
                    {section.subtitle}
                </p>
                <div className="mt-8 grid items-start gap-8 lg:grid-cols-[minmax(0,6fr)_minmax(0,5fr)] lg:gap-12">
                    <div className="lg:sticky lg:top-24">
                        <div className="relative overflow-hidden rounded-sheet">
                            <Room done={working} />
                            {items.map((item, index) =>
                                isSpot(item.icon) ? (
                                    <button
                                        key={index}
                                        type="button"
                                        aria-pressed={done.has(index)}
                                        aria-label={item.title}
                                        title={item.title}
                                        onClick={() => toggle(index)}
                                        className="group absolute flex size-11 -translate-1/2 items-center justify-center rounded-full"
                                        style={{
                                            left: `${ROOM_SPOTS[item.icon].left}%`,
                                            top: `${ROOM_SPOTS[item.icon].top}%`,
                                        }}
                                    >
                                        <span
                                            className={cn(
                                                'flex size-8 items-center justify-center rounded-full border-2 border-white text-base font-bold text-white shadow-raised transition-transform duration-200 ease-spring group-hover:scale-125',
                                                done.has(index)
                                                    ? 'bg-brand-600'
                                                    : 'bg-ink',
                                            )}
                                        >
                                            {done.has(index) ? (
                                                <Check
                                                    aria-hidden="true"
                                                    className="size-5 animate-pop"
                                                />
                                            ) : (
                                                formatNumber(index + 1, locale)
                                            )}
                                        </span>
                                    </button>
                                ) : null,
                            )}
                            {complete ? (
                                <span
                                    aria-hidden="true"
                                    className="pointer-events-none absolute right-[8%] bottom-[5%] -rotate-12 animate-stamp rounded-control border-4 border-double border-danger-fg bg-surface/95 px-3 py-0.5 text-lg font-bold text-danger-fg sm:px-4 sm:py-1 sm:text-2xl"
                                >
                                    {section.sign}
                                </span>
                            ) : null}
                        </div>
                        <div className="mt-4 flex items-center gap-4">
                            <span
                                aria-hidden="true"
                                className="h-2 flex-1 overflow-hidden rounded-pill bg-surface-sunken"
                            >
                                <span
                                    className="block size-full origin-left bg-brand-600 transition-transform duration-500 ease-standard"
                                    style={{
                                        transform: `scaleX(${done.size / items.length})`,
                                    }}
                                />
                            </span>
                            <p
                                role="status"
                                className="text-base font-semibold text-ink tabular-nums"
                            >
                                {complete
                                    ? section.sign
                                    : t('home.visit.progress', {
                                          done: done.size,
                                          total: items.length,
                                      })}
                            </p>
                        </div>
                    </div>
                    <div>
                        <ol className="divide-y divide-line border-y border-line">
                            {items.map((item, index) => (
                                <li key={index}>
                                    <label
                                        htmlFor={`${listId}-${index}`}
                                        className="group flex cursor-pointer items-start gap-4 py-3"
                                    >
                                        <span className="relative mt-0.5 flex size-8 shrink-0">
                                            <input
                                                id={`${listId}-${index}`}
                                                type="checkbox"
                                                checked={done.has(index)}
                                                onChange={() => toggle(index)}
                                                aria-describedby={`${listId}-${index}-tip`}
                                                className="peer absolute inset-0 size-8 cursor-pointer appearance-none rounded-full border-2 border-line-strong transition-colors group-hover:border-brand-600 checked:border-brand-600 checked:bg-brand-600"
                                            />
                                            <span
                                                aria-hidden="true"
                                                className="pointer-events-none relative m-auto text-base font-bold text-ink peer-checked:text-white"
                                            >
                                                {done.has(index) ? (
                                                    <Check className="size-5 animate-pop" />
                                                ) : (
                                                    formatNumber(
                                                        index + 1,
                                                        locale,
                                                    )
                                                )}
                                            </span>
                                        </span>
                                        <span>
                                            <span className="block text-lg leading-snug font-semibold text-ink">
                                                {item.title}
                                            </span>
                                            <span
                                                id={`${listId}-${index}-tip`}
                                                className="mt-0.5 block text-base text-ink-muted"
                                            >
                                                {item.body}
                                            </span>
                                        </span>
                                    </label>
                                </li>
                            ))}
                        </ol>
                        {showButton ? (
                            <ButtonLink
                                href={publicNav.safety}
                                variant="outline"
                                className="mt-6"
                            >
                                {section.button}
                            </ButtonLink>
                        ) : null}
                    </div>
                </div>
            </div>
        </section>
    );
}
