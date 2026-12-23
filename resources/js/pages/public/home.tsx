import {
    ArrowRight,
    BadgeCheck,
    Briefcase,
    Building2,
    Factory,
    House,
    MapPinned,
    ShieldCheck,
    Store,
    Warehouse,
} from 'lucide-react';
import { Fragment } from 'react';
import type { ReactNode } from 'react';
import { AdSlot, AdSlotListItem } from '@/components/ads/AdSlot';
import { AppLink } from '@/components/AppLink';
import { HeroSearch } from '@/components/discovery/HeroSearch';
import { Seo } from '@/components/discovery/Seo';
import { PropertyCardFavourite } from '@/components/engagement/PropertyCardFavourite';
import { PropertyCard } from '@/components/property/PropertyCard';
import { ButtonLink, EmptyState } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { PublicLayout } from '@/layouts/PublicLayout';
import { formatNumber } from '@/lib/format';
import { dashboardNav } from '@/lib/nav';
import { index as propertiesIndex } from '@/routes/properties';
import { show as categoryShow } from '@/routes/categories';
import { show as locationShow } from '@/routes/locations';
import type {
    CategoryTile,
    FilterLists,
    PopularArea,
    SeoData,
} from '@/types/discovery';
import type { PropertyCardData } from '@/types/property';

type Props = {
    categories: CategoryTile[];
    latest: PropertyCardData[];
    popularAreas: PopularArea[];
    publicTotal: number;
    options: FilterLists;
    seo: SeoData;
};

/** Pick a decorative icon from the category slug / icon name. */
function categoryIcon(tile: CategoryTile) {
    const key = `${tile.icon ?? ''} ${tile.slug}`.toLowerCase();

    if (/shop|store|retail|market/.test(key)) {
        return Store;
    }

    if (/office|commercial/.test(key)) {
        return Briefcase;
    }

    if (/ware|godown|storage/.test(key)) {
        return Warehouse;
    }

    if (/factory|industr/.test(key)) {
        return Factory;
    }

    if (/flat|apartment|building/.test(key)) {
        return Building2;
    }

    return House;
}

const TRUST_ITEMS = [
    { key: 'approved', icon: ShieldCheck },
    { key: 'verified', icon: BadgeCheck },
    { key: 'map', icon: MapPinned },
    { key: 'direct', icon: House },
] as const;

export default function Home({
    categories,
    latest,
    popularAreas,
    publicTotal,
    options,
    seo,
}: Props) {
    const t = useT();
    const { locale } = useLocale();

    return (
        <>
            <Seo seo={seo} />

            <section className="border-b border-line bg-brand-50">
                <div className="mx-auto max-w-page px-4 py-10 sm:px-6 sm:py-14 lg:px-8 lg:py-16">
                    <div className="max-w-3xl">
                        <h1 className="text-3xl leading-snug font-bold text-ink md:text-5xl">
                            {t('discovery.home.heading')}
                        </h1>
                        <p className="mt-3 text-lg leading-8 text-ink-muted">
                            {publicTotal > 0
                                ? t('discovery.home.subheadingCount', {
                                      plural: publicTotal,
                                      count: formatNumber(publicTotal, locale),
                                  })
                                : t('discovery.home.subheading')}
                        </p>
                    </div>
                    <div className="mt-8">
                        <HeroSearch options={options} />
                    </div>
                </div>
            </section>

            <div className="mx-auto max-w-page px-4 sm:px-6 lg:px-8">
                <AdSlot placement="home_after_hero" />
            </div>

            <section
                aria-labelledby="home-categories"
                className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8"
            >
                <h2
                    id="home-categories"
                    className="text-2xl font-bold text-ink"
                >
                    {t('discovery.home.categories')}
                </h2>
                {categories.length === 0 ? (
                    <p className="mt-3 text-base text-ink-muted">
                        {t('discovery.home.categoriesEmpty')}
                    </p>
                ) : (
                    <ul className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        {categories.map((tile) => {
                            const Icon = categoryIcon(tile);

                            return (
                                <li key={tile.id}>
                                    <AppLink
                                        href={categoryShow.url({
                                            category: tile.slug,
                                        })}
                                        className="flex h-full min-h-28 flex-col items-center justify-center gap-2 rounded-card border border-line bg-surface p-4 text-center shadow-card transition-shadow duration-150 hover:shadow-raised"
                                    >
                                        <span
                                            aria-hidden="true"
                                            className="flex size-12 items-center justify-center rounded-full bg-brand-50 text-brand-600"
                                        >
                                            <Icon className="size-6" />
                                        </span>
                                        <span className="text-base leading-6 font-semibold text-ink">
                                            {tile.name}
                                        </span>
                                        <span className="text-sm text-ink-muted">
                                            {t('discovery.home.categoryCount', {
                                                plural: tile.count,
                                                count: formatNumber(
                                                    tile.count,
                                                    locale,
                                                ),
                                            })}
                                        </span>
                                    </AppLink>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </section>

            <div className="mx-auto max-w-page px-4 sm:px-6 lg:px-8">
                <AdSlot placement="home_after_categories" />
            </div>

            <section
                aria-labelledby="home-latest"
                className="border-y border-line bg-surface"
            >
                <div className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-end justify-between gap-3">
                        <h2
                            id="home-latest"
                            className="text-2xl font-bold text-ink"
                        >
                            {t('discovery.home.latest')}
                        </h2>
                        {latest.length > 0 ? (
                            <AppLink
                                href={propertiesIndex.url()}
                                className="inline-flex min-h-11 items-center gap-1 text-base font-semibold text-brand-700 underline-offset-4 hover:underline"
                            >
                                {t('common.viewAll')}
                                <ArrowRight
                                    aria-hidden="true"
                                    className="size-4"
                                />
                            </AppLink>
                        ) : null}
                    </div>

                    {latest.length === 0 ? (
                        <EmptyState
                            className="mt-5"
                            icon={<House />}
                            title={t('discovery.home.latestEmptyTitle')}
                            description={t('discovery.home.latestEmptyBody')}
                            action={
                                <ButtonLink href={dashboardNav.createProperty}>
                                    {t('nav.postProperty')}
                                </ButtonLink>
                            }
                        />
                    ) : (
                        <ul className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {latest.map((property, index) => (
                                <Fragment key={property.id}>
                                    <li>
                                        <PropertyCard
                                            property={property}
                                            priority={index < 4}
                                            actions={
                                                <PropertyCardFavourite
                                                    property={property}
                                                />
                                            }
                                        />
                                    </li>
                                    {index === 3 && latest.length > 4 ? (
                                        <AdSlotListItem placement="home_between_listings" />
                                    ) : null}
                                </Fragment>
                            ))}
                        </ul>
                    )}
                </div>
            </section>

            {popularAreas.length > 0 ? (
                <section
                    aria-labelledby="home-areas"
                    className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8"
                >
                    <h2 id="home-areas" className="text-2xl font-bold text-ink">
                        {t('discovery.home.areas')}
                    </h2>
                    <ul className="mt-5 flex flex-wrap gap-3">
                        {popularAreas.map((area) => (
                            <li key={area.slug}>
                                <AppLink
                                    href={locationShow.url({
                                        kind: area.kind,
                                        slug: area.slug,
                                    })}
                                    className="inline-flex min-h-11 items-center gap-2 rounded-pill border border-line-strong bg-surface px-4 py-2 text-base font-medium text-ink hover:bg-surface-sunken"
                                >
                                    {area.name}
                                    {area.parent ? (
                                        <span className="text-sm text-ink-muted">
                                            {area.parent}
                                        </span>
                                    ) : null}
                                    <span className="rounded-pill bg-brand-100 px-2 text-sm font-semibold text-brand-800">
                                        {formatNumber(area.count, locale)}
                                    </span>
                                </AppLink>
                            </li>
                        ))}
                    </ul>
                </section>
            ) : null}

            <section
                aria-labelledby="home-trust"
                className="border-y border-line bg-surface"
            >
                <div className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8">
                    <h2 id="home-trust" className="text-2xl font-bold text-ink">
                        {t('discovery.home.trust.title')}
                    </h2>
                    <ul className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {TRUST_ITEMS.map(({ key, icon: Icon }) => (
                            <li key={key} className="flex gap-3">
                                <span
                                    aria-hidden="true"
                                    className="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600"
                                >
                                    <Icon className="size-6" />
                                </span>
                                <div>
                                    <h3 className="text-base leading-6 font-semibold text-ink">
                                        {t(`discovery.home.trust.${key}.title`)}
                                    </h3>
                                    <p className="mt-1 text-sm leading-6 text-ink-muted">
                                        {t(`discovery.home.trust.${key}.body`)}
                                    </p>
                                </div>
                            </li>
                        ))}
                    </ul>
                </div>
            </section>

            <section className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8">
                <div className="flex flex-col items-start justify-between gap-4 rounded-sheet bg-navy-900 p-6 text-white sm:flex-row sm:items-center sm:p-8">
                    <div className="max-w-xl">
                        <h2 className="text-2xl leading-snug font-bold">
                            {t('discovery.home.owner.title')}
                        </h2>
                        <p className="mt-2 text-base leading-7 text-slate-200">
                            {t('discovery.home.owner.body')}
                        </p>
                    </div>
                    <ButtonLink href={dashboardNav.createProperty} size="lg">
                        {t('nav.postProperty')}
                    </ButtonLink>
                </div>
            </section>
        </>
    );
}

Home.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
