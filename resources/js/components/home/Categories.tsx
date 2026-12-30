import { AppLink } from '@/components/AppLink';
import { CategoryIcon } from '@/components/catalog/CategoryIcon';
import { useInView } from '@/hooks/useInView';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { stagger } from '@/lib/motion';
import { cn } from '@/lib/utils';
import { show as categoryShow } from '@/routes/categories';
import { index as propertiesIndex } from '@/routes/properties';
import type { CategoriesSectionData, HomeCategory } from '@/types/home';
import { HomeImage } from './HomeImage';
import { SectionHeading } from './SectionHeading';

const TYPES_SHOWN = 6;

/**
 * Each main category as a photo; from 640px the property types that have listings are
 * under it (phones get them on the category page).
 */
export function Categories({
    section,
    categories,
}: {
    section: CategoriesSectionData;
    categories: HomeCategory[];
}) {
    const [ref, seen] = useInView<HTMLUListElement>();
    const t = useT();
    const { locale } = useLocale();

    return (
        <section
            aria-labelledby="home-categories"
            className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8 lg:py-section-lg"
        >
            <SectionHeading
                id="home-categories"
                title={section.title}
                subtitle={section.subtitle}
            />
            {categories.length === 0 ? (
                <p className="mt-6 text-base text-ink-muted">
                    {t('discovery.home.categoriesEmpty')}
                </p>
            ) : (
                <ul
                    ref={ref}
                    data-tour="categories"
                    className="mt-6 grid grid-cols-2 gap-3 sm:gap-x-5 sm:gap-y-8 lg:mt-8 lg:grid-cols-4"
                >
                    {categories.map((category, index) => (
                        <li key={category.id}>
                            <AppLink
                                href={categoryShow.url({
                                    category: category.slug,
                                })}
                                className="group relative isolate flex aspect-square items-end overflow-hidden rounded-sheet bg-paint-glow sm:aspect-[4/3]"
                            >
                                <span
                                    className={cn(
                                        'door-leaf absolute inset-0 -z-10 overflow-hidden bg-brand-800',
                                        seen && 'animate-peek',
                                    )}
                                    style={{
                                        animationDelay: stagger(index, 200),
                                    }}
                                >
                                    {section.images[category.slug] ? (
                                        <HomeImage
                                            image={
                                                section.images[category.slug]
                                            }
                                            alt=""
                                            sizes="(min-width: 1024px) 19rem, (min-width: 640px) 50vw, 100vw"
                                            width={1600}
                                            height={1200}
                                        />
                                    ) : (
                                        <CategoryIcon
                                            name={category.icon}
                                            className="absolute top-4 right-4 size-12 text-brand-300"
                                        />
                                    )}
                                </span>
                                <span className="flex w-full flex-col justify-between bg-linear-to-t from-brand-900/95 to-transparent px-3 pt-14 pb-3 text-white sm:flex-row sm:items-end sm:gap-3 sm:px-4">
                                    <span className="text-xl font-bold">
                                        {category.name}
                                    </span>
                                    <span className="shrink-0 text-base font-medium">
                                        {t('discovery.home.categoryCount', {
                                            plural: category.count,
                                            count: formatNumber(
                                                category.count,
                                                locale,
                                            ),
                                        })}
                                    </span>
                                </span>
                            </AppLink>
                            <ul className="mt-2 hidden sm:block">
                                {category.subcategories
                                    .filter((type) => type.count > 0)
                                    .sort((a, b) => b.count - a.count)
                                    .slice(0, TYPES_SHOWN)
                                    .map((type) => (
                                        <li key={type.id}>
                                            <AppLink
                                                href={propertiesIndex.url({
                                                    query: {
                                                        category: category.slug,
                                                        subcategory: type.slug,
                                                    },
                                                })}
                                                className="flex min-h-11 items-center justify-between gap-2 border-b border-line px-1 text-base text-ink underline-offset-4 hover:text-brand-700 hover:underline"
                                            >
                                                {type.name}
                                                <span className="text-sm text-ink-muted tabular-nums">
                                                    {formatNumber(
                                                        type.count,
                                                        locale,
                                                    )}
                                                </span>
                                            </AppLink>
                                        </li>
                                    ))}
                            </ul>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
