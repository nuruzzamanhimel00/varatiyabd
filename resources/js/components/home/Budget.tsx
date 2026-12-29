import { useState } from 'react';
import type { CSSProperties } from 'react';
import { AppLink } from '@/components/AppLink';
import { Building, buildingWidth } from '@/components/art/Building';
import { buildingForCategory } from '@/components/art/Street';
import { ButtonLink } from '@/components/ui';
import { useGlide } from '@/hooks/useGlide';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatTaka } from '@/lib/format';
import { glowFor } from '@/lib/home';
import { index as propertyIndex } from '@/routes/properties';
import type { BudgetFigures, ButtonSectionData } from '@/types/home';

/**
 * A street at night and a rent slider: the more listings of a category fit the budget, the more
 * windows of its building are lit. Every number is a live count, and each building and the
 * button open exactly those listings.
 */
export function Budget({
    section,
    figures,
}: {
    section: ButtonSectionData;
    figures: BudgetFigures;
}) {
    const t = useT();
    const { locale } = useLocale();
    const { stops, categories } = figures;
    const [stop, setStop] = useState(figures.start);
    const rent = stops[stop];
    const total = categories.reduce((sum, { counts }) => sum + counts[stop], 0);
    const shownRent = useGlide(rent);
    const shownTotal = useGlide(total);
    const listings = (count: number) => t('home.budget.count', { count });

    return (
        <section
            aria-labelledby="home-budget"
            className="overflow-hidden bg-navy-900 text-white"
        >
            <div className="mx-auto grid max-w-page gap-x-16 gap-y-10 px-4 pt-section sm:px-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:px-8 lg:pt-section-lg">
                <div className="lg:pb-section">
                    <h2
                        id="home-budget"
                        className="text-2xl font-bold md:text-3xl"
                    >
                        {section.title}
                    </h2>
                    <p className="mt-2 text-base text-slate-200 md:text-lg">
                        {section.subtitle}
                    </p>
                    <label
                        htmlFor="home-budget-range"
                        className="mt-8 block text-base text-slate-200"
                    >
                        {t('home.budget.label')}
                    </label>
                    <p
                        aria-hidden="true"
                        className="text-4xl leading-tight font-bold text-paint-glow tabular-nums sm:text-5xl"
                    >
                        {formatTaka(shownRent, locale)}
                    </p>
                    <input
                        id="home-budget-range"
                        type="range"
                        min={0}
                        max={stops.length - 1}
                        step={1}
                        value={stop}
                        onChange={(event) =>
                            setStop(Number(event.target.value))
                        }
                        aria-valuetext={`${formatTaka(rent, locale)}, ${listings(total)}`}
                        className="budget-range mt-2 rounded-control focus-visible:outline-white"
                        style={
                            {
                                '--filled': `${(stop / (stops.length - 1)) * 100}%`,
                                '--range-rest': 'rgb(255 255 255 / 0.25)',
                            } as CSSProperties
                        }
                    />
                    <div
                        aria-hidden="true"
                        className="flex justify-between text-sm text-slate-200"
                    >
                        <span>{formatTaka(stops[0], locale)}</span>
                        <span>
                            {formatTaka(stops[stops.length - 1], locale)}
                        </span>
                    </div>
                    <div className="mt-6 flex min-h-12 flex-wrap items-center gap-x-6 gap-y-3">
                        <p className="text-xl font-semibold tabular-nums">
                            {total > 0
                                ? listings(shownTotal)
                                : t('home.budget.none')}
                        </p>
                        {total > 0 ? (
                            <ButtonLink
                                href={propertyIndex.url({
                                    query: { max_rent: rent },
                                })}
                                className="focus-visible:outline-white"
                            >
                                {section.button}
                            </ButtonLink>
                        ) : null}
                    </div>
                </div>
                <ul className="flex items-end gap-3 self-end sm:gap-6">
                    {categories.map(({ slug, name, counts }) => {
                        const kind = buildingForCategory(slug);
                        const count = counts[stop];

                        return (
                            <li
                                key={slug}
                                className="flex min-w-0 flex-col self-stretch"
                                style={{ flex: `${buildingWidth(kind)} 1 0` }}
                            >
                                <AppLink
                                    href={propertyIndex.url({
                                        query: {
                                            category: slug,
                                            max_rent: rent,
                                        },
                                    })}
                                    className="flex flex-1 flex-col justify-end rounded-control text-center hover:underline focus-visible:outline-white"
                                >
                                    <Building
                                        kind={kind}
                                        glow={glowFor(
                                            count,
                                            counts[counts.length - 1],
                                        )}
                                    />
                                    <span className="flex min-h-20 flex-col items-center border-t-4 border-paint-sand pt-2">
                                        <span className="text-sm leading-snug font-semibold sm:text-base">
                                            {name}
                                        </span>
                                        <span className="text-sm text-slate-200 tabular-nums">
                                            {t('home.budget.short', { count })}
                                        </span>
                                    </span>
                                </AppLink>
                            </li>
                        );
                    })}
                </ul>
            </div>
        </section>
    );
}
