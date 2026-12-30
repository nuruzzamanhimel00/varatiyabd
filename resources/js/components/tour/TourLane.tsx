import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';

/** Outlines of the houses in the lane, each 24 wide and standing on y = 40. */
const HOUSES = [
    { wall: 'M4 22h16v18H4Z', roof: 'M1 23 12 13l11 10Z', y: 27 },
    { wall: 'M5 9h14v31H5Z', roof: 'M3 7h18v3H3Z', y: 15 },
    { wall: 'M3 19h18v21H3Z', roof: 'M1 16h22v4H1Z', y: 25 },
    { wall: 'M6 4h12v36H6Z', roof: 'M4 2h16v3H4Z', y: 10 },
    { wall: 'M4 16h16v24H4Z', roof: 'M2 17l10-7 10 7Z', y: 22 },
];

const PAINT = [
    'fill-paint-brick',
    'fill-paint-sky',
    'fill-paint-rose',
    'fill-brand-600',
    'fill-paint-sky-deep',
];

/**
 * Progress of the tour as a lane: one house per chapter. A house gets its colour when the
 * visitor reaches it and its window lights up when the chapter is done.
 */
export function TourLane({
    current,
    total,
    className,
}: {
    /** Number of the current chapter, from 1. */
    current: number;
    total: number;
    className?: string;
}) {
    const t = useT();

    return (
        <div
            role="progressbar"
            aria-label={t('tour.progress')}
            aria-valuemin={1}
            aria-valuemax={total}
            aria-valuenow={current}
            aria-valuetext={t('tour.step', { current, total })}
            className={className}
        >
            <div aria-hidden="true" className="flex items-end">
                {Array.from({ length: total }, (_, index) => {
                    const house = HOUSES[index % HOUSES.length];
                    const reached = index < current;
                    const done = index < current - 1;

                    return (
                        <svg
                            key={index}
                            viewBox="0 0 24 40"
                            className={cn(
                                'block max-h-8 min-w-0 flex-1 overflow-visible md:max-h-12',
                                index === current - 1 && 'animate-hop',
                            )}
                        >
                            <g
                                className={cn(
                                    'transition-[fill] duration-500',
                                    reached
                                        ? PAINT[index % PAINT.length]
                                        : 'fill-line',
                                )}
                            >
                                <path d={house.wall} />
                                <path d={house.roof} />
                            </g>
                            <rect
                                x="9"
                                y={house.y}
                                width="6"
                                height="7"
                                rx="1"
                                className={cn(
                                    'transition-[fill] delay-300 duration-500',
                                    done
                                        ? 'fill-paint-glow'
                                        : reached
                                          ? 'fill-navy-900'
                                          : 'fill-surface',
                                )}
                            />
                        </svg>
                    );
                })}
            </div>
            <div
                aria-hidden="true"
                className="h-1.5 overflow-hidden rounded-pill bg-line"
            >
                <div
                    className="h-full origin-left rounded-pill bg-brand-600 transition-transform duration-500 ease-standard"
                    style={{ transform: `scaleX(${current / total})` }}
                />
            </div>
        </div>
    );
}
