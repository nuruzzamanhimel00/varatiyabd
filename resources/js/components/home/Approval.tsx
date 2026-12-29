import { Check, Search } from 'lucide-react';
import { useState } from 'react';
import { Building } from '@/components/art/Building';
import { useInView } from '@/hooks/useInView';
import { useLocale } from '@/hooks/useLocale';
import { formatNumber } from '@/lib/format';
import type { ItemsSectionData } from '@/types/home';

/** How long after the start each step is reached, in ms. */
const STEP = 800;

/**
 * What happens before a listing is public: a listing sheet is looked over and stamped while
 * the steps beside it are ticked off. All text is there from the start.
 */
export function Approval({
    section,
}: {
    section: ItemsSectionData & { sign: string };
}) {
    const { locale } = useLocale();
    const [ref, seen] = useInView<HTMLDivElement>(0.4);
    const [stamped, setStamped] = useState(false);
    const [stamps, setStamps] = useState(0);
    const stampedAt = STEP * Math.max(1, section.items.length - 2) + 300;

    return (
        <section
            aria-labelledby="home-approval"
            className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8 lg:py-section-lg"
        >
            <div
                ref={ref}
                className="grid items-center gap-10 lg:grid-cols-2 lg:gap-16"
            >
                <div
                    aria-hidden="true"
                    className="flex justify-center rounded-sheet bg-paint-sand px-4 py-10"
                    onPointerEnter={() => stamped && setStamps((n) => n + 1)}
                >
                    <div className="relative w-full max-w-72 -rotate-2 rounded-card bg-surface p-3 shadow-raised">
                        <div className="flex h-40 items-end justify-center gap-1 overflow-hidden rounded-control bg-brand-900 px-6">
                            <Building kind="house" className="w-20" />
                            <Building kind="flat" className="w-16" />
                            <Building kind="shop" className="w-20" />
                        </div>
                        <div className="mt-4 space-y-2 pb-3">
                            <div className="h-3 w-3/4 rounded-pill bg-line-strong" />
                            <div className="h-3 w-1/2 rounded-pill bg-line" />
                            <div className="h-4 w-1/3 rounded-pill bg-brand-600" />
                        </div>
                        {seen ? (
                            <>
                                <Search
                                    className="absolute top-1/4 left-1/4 size-24 animate-inspect text-ink"
                                    strokeWidth={1.75}
                                />
                                <span
                                    key={stamps}
                                    onAnimationEnd={() => setStamped(true)}
                                    className="absolute right-3 bottom-4 -rotate-12 animate-stamp rounded-control border-4 border-double border-danger-fg bg-surface/90 px-3 py-1 text-xl font-bold text-danger-fg"
                                    style={{
                                        animationDelay:
                                            stamps === 0
                                                ? `${stampedAt}ms`
                                                : '0ms',
                                    }}
                                >
                                    {section.sign}
                                </span>
                            </>
                        ) : null}
                    </div>
                </div>
                <div>
                    <h2
                        id="home-approval"
                        className="text-2xl font-bold text-ink md:text-3xl"
                    >
                        {section.title}
                    </h2>
                    <p className="mt-2 text-base text-ink-muted md:text-lg">
                        {section.subtitle}
                    </p>
                    <ol className="mt-6 space-y-5">
                        {section.items.map((item, index) => (
                            <li key={index} className="flex gap-4">
                                <span
                                    aria-hidden="true"
                                    className="relative flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-800"
                                >
                                    {formatNumber(index + 1, locale)}
                                    {seen ? (
                                        <span
                                            className="absolute inset-0 flex animate-pop items-center justify-center rounded-full bg-brand-600 text-white"
                                            style={{
                                                animationDelay: `${index * STEP + 200}ms`,
                                            }}
                                        >
                                            <Check className="size-5" />
                                        </span>
                                    ) : null}
                                </span>
                                <div className="pt-1">
                                    <h3 className="text-lg leading-snug font-semibold text-ink">
                                        {item.title}
                                    </h3>
                                    <p className="mt-1 text-base text-ink-muted">
                                        {item.body}
                                    </p>
                                </div>
                            </li>
                        ))}
                    </ol>
                </div>
            </div>
        </section>
    );
}
