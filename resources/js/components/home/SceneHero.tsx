import { AppLink } from '@/components/AppLink';
import { Building, buildingWidth } from '@/components/art/Building';
import type { BuildingKind } from '@/components/art/Building';
import { buildingForCategory } from '@/components/art/Street';
import { ToLetSign } from '@/components/art/ToLetSign';
import { useT } from '@/hooks/useT';
import { stagger } from '@/lib/motion';
import { cn } from '@/lib/utils';
import { show as categoryShow } from '@/routes/categories';
import type { HomeCategory } from '@/types/home';

type Plot = { kind: BuildingKind; category?: HomeCategory; wide?: boolean };

/** The main categories with ordinary houses in between, so the row reads as a street. */
function plots(categories: HomeCategory[]): Plot[] {
    const named = categories.slice(0, 4).map((category) => ({
        kind: buildingForCategory(category.slug),
        category,
    }));
    const filler: Plot[] = [
        { kind: 'house' },
        { kind: 'tower', wide: true },
        { kind: 'mess', wide: true },
    ];
    const row: Plot[] = [];

    for (let i = 0; i < Math.max(named.length, filler.length); i++) {
        row.push(...filler.slice(i, i + 1), ...named.slice(i, i + 1));
    }

    return row;
}

/**
 * The drawn hero picture: a street at dusk. Buildings rise one after another, their windows
 * light up and the "to let" board swings to rest. The category buildings are links.
 */
export function SceneHero({
    categories,
    sign,
}: {
    categories: HomeCategory[];
    sign: string;
}) {
    const t = useT();

    return (
        <div className="relative">
            <div
                aria-hidden="true"
                className="absolute top-0 right-[12%] size-16 rounded-pill bg-paint-cream opacity-90 md:size-20"
            />
            <span
                aria-hidden="true"
                className="absolute inset-y-0 left-0 w-1 bg-paint-sand"
            />
            <div className="absolute top-0 left-0 z-10 border-t-4 border-paint-sand pr-2 pl-4">
                <ToLetSign text={sign} delay={900} />
            </div>
            <nav
                aria-label={t('home.hero.street')}
                className="overflow-hidden pt-24 md:pt-16"
            >
                <ul className="flex items-end gap-1 sm:gap-2">
                    {plots(categories).map(
                        ({ kind, category, wide }, index) => {
                            const delay = stagger(index, 90);

                            return (
                                <li
                                    key={index}
                                    aria-hidden={category ? undefined : true}
                                    className={cn(
                                        'min-w-0 animate-rise',
                                        wide && 'hidden sm:block',
                                    )}
                                    style={{
                                        flex: `${buildingWidth(kind)} 1 0`,
                                        animationDelay: delay,
                                    }}
                                >
                                    {category ? (
                                        <AppLink
                                            href={categoryShow.url({
                                                category: category.slug,
                                            })}
                                            aria-label={category.name}
                                            title={category.name}
                                            className="block pt-3 focus-visible:outline-white"
                                        >
                                            <Building
                                                kind={kind}
                                                delay={index * 90}
                                            />
                                        </AppLink>
                                    ) : (
                                        <Building
                                            kind={kind}
                                            delay={index * 90}
                                        />
                                    )}
                                </li>
                            );
                        },
                    )}
                </ul>
            </nav>
        </div>
    );
}
