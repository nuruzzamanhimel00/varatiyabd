import { useState } from 'react';
import type { CSSProperties } from 'react';
import { CountUp } from '@/components/motion/CountUp';
import { useInView } from '@/hooks/useInView';
import { useTilt } from '@/hooks/useTilt';
import { prefersReducedMotion } from '@/lib/motion';
import { cn } from '@/lib/utils';
import type { HomeCounter, SectionText } from '@/types/home';
import { PAPER } from './paper';

/** Streets, park and river, drawn once and cut into the three folds of the map. */
function MapPanel({ fold }: { fold: 0 | 1 | 2 }) {
    return (
        <svg
            viewBox={`${fold * 200} 0 200 300`}
            preserveAspectRatio="none"
            className={cn(
                'popmap-panel block h-full flex-1',
                fold === 1 ? 'bg-paint-cream' : 'bg-surface',
            )}
        >
            <path
                d="M0 236c120-46 180 40 300 10s170-70 300-34v88H0Z"
                className="fill-info-border/70"
            />
            <path
                d="M36 40h120v84H36Zm414 20h112v90H450Z"
                className="fill-brand-200"
            />
            <path
                d="M0 160h600M200-10l-30 330M420-10l24 330M0 20l600 60"
                fill="none"
                className="stroke-paint-sand"
                strokeWidth="15"
            />
            <path
                d="M0 160h600M200-10l-30 330M420-10l24 330M0 20l600 60"
                fill="none"
                className="stroke-surface"
                strokeWidth="9"
            />
            {[
                [228, 104],
                [270, 112],
                [340, 116],
                [240, 184],
                [330, 188],
                [60, 184],
                [500, 176],
            ].map(([x, y]) => (
                <path
                    key={`${x}-${y}`}
                    d={`M${x} ${y}h28v22h-28Z`}
                    className="fill-paint-sand"
                />
            ))}
            <path
                d={`M${fold * 200} 0v300M${fold * 200 + 200} 0v300`}
                className="stroke-ink/15"
                strokeWidth="2"
            />
        </svg>
    );
}

function PaperFigure({
    counter,
    index,
}: {
    counter: HomeCounter;
    index: number;
}) {
    const [dipped, setDipped] = useState(false);
    const { art, box, text } = PAPER[counter.source];

    // Pointing at or tapping a figure folds it down; it then springs up again.
    const dip = () => {
        if (!dipped && !prefersReducedMotion()) {
            setDipped(true);
            window.setTimeout(() => setDipped(false), 180);
        }
    };

    return (
        <li
            className="relative w-[calc(50%-0.5rem)] max-w-60 lg:w-[calc(33.333%-3rem)]"
            onPointerEnter={dip}
        >
            <div
                className={cn('paper relative', dipped && 'is-dipped')}
                style={
                    {
                        '--paper-delay': `${0.75 + index * 0.11}s`,
                    } as CSSProperties
                }
            >
                <svg
                    viewBox="-6 -8 212 170"
                    aria-hidden="true"
                    className="block w-full overflow-visible drop-shadow-lg"
                >
                    {/* The white rim of cut paper. */}
                    <g
                        className="stroke-white"
                        strokeWidth="9"
                        strokeLinejoin="round"
                    >
                        {art}
                    </g>
                    {art}
                </svg>
                <p
                    className={cn(
                        'absolute flex items-center justify-center text-3xl leading-none font-bold sm:text-4xl',
                        box,
                        text,
                    )}
                >
                    <CountUp value={counter.count} />
                </p>
            </div>
            <p className="relative mt-2 text-center text-base leading-snug font-semibold text-ink">
                <span className="inline-block rounded-pill bg-surface px-3 py-1 shadow-card">
                    {counter.label}
                </span>
            </p>
        </li>
    );
}

/**
 * Live totals as a pop-up map: it unfolds when it comes into view, then a paper figure stands
 * up for each number.
 */
export function Counters({
    section,
    counters,
}: {
    section: SectionText;
    counters: HomeCounter[];
}) {
    const [ref, seen] = useInView<HTMLDivElement>(0.25);
    const tilt = useTilt();

    return (
        <section
            aria-labelledby="home-stats"
            className="overflow-hidden bg-brand-200"
        >
            <div className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8 lg:py-section-lg">
                <h2
                    id="home-stats"
                    className="text-center text-2xl font-bold text-ink md:text-4xl"
                >
                    {section.title}
                </h2>
                <p className="mx-auto mt-2 max-w-xl text-center text-base text-ink md:text-lg">
                    {section.subtitle}
                </p>
                <div
                    ref={ref}
                    className={cn(
                        'popmap mx-auto mt-6 max-w-4xl',
                        !seen && 'is-folded',
                    )}
                    {...tilt}
                >
                    <div data-tilt className="popmap-stage relative">
                        <div
                            aria-hidden="true"
                            className="popmap-floor absolute inset-x-0 -bottom-4 flex h-[88%] drop-shadow-2xl"
                        >
                            <MapPanel fold={0} />
                            <MapPanel fold={1} />
                            <MapPanel fold={2} />
                        </div>
                        <ul className="relative flex flex-wrap items-end justify-center gap-x-4 gap-y-6 pb-8 lg:gap-x-16">
                            {counters.map((counter, index) => (
                                <PaperFigure
                                    key={counter.source}
                                    counter={counter}
                                    index={index}
                                />
                            ))}
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    );
}
