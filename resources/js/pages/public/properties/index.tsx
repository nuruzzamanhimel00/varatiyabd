import { router, usePage } from '@inertiajs/react';
import { Map as MapIcon, SlidersHorizontal } from 'lucide-react';
import { Fragment, useState } from 'react';
import type { ReactNode } from 'react';
import { AdSlot, AdSlotListItem } from '@/components/ads/AdSlot';
import { isAdBreak } from '@/components/ads/isAdBreak';
import { AppLink } from '@/components/AppLink';
import { ActiveFilters } from '@/components/discovery/ActiveFilters';
import { Breadcrumbs } from '@/components/discovery/Breadcrumbs';
import { FilterPanel } from '@/components/discovery/FilterPanel';
import {
    buildChips,
    draftFromFilters,
    draftToParams,
    paramsFromFilters,
} from '@/components/discovery/filterParams';
import type {
    FilterChip,
    FilterDraft,
} from '@/components/discovery/filterParams';
import { Seo } from '@/components/discovery/Seo';
import { useNavigationState } from '@/components/discovery/useNavigationState';
import { PropertyCardFavourite } from '@/components/engagement/PropertyCardFavourite';
import { SaveSearchButton } from '@/components/saved-searches/SaveSearchButton';
import { PropertyCard } from '@/components/property/PropertyCard';
import { PropertyCardSkeletonGrid } from '@/components/property/PropertyCardSkeleton';
import {
    Alert,
    Button,
    ButtonLink,
    Dialog,
    EmptyState,
    FormField,
    Pagination,
    Select,
} from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { PageBanner } from '@/components/layout/PageBanner';
import { PlotScene } from '@/components/art/scenes';
import { buildingForCategory } from '@/components/art/Street';
import { stagger } from '@/lib/motion';
import { PublicLayout } from '@/layouts/PublicLayout';
import { formatNumber } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import type {
    FilterLists,
    LandingData,
    Paginated,
    SearchFilters,
    SelectedFilters,
    SeoData,
    SortKey,
} from '@/types/discovery';
import type { PropertyCardData } from '@/types/property';
import type { PageProps } from '@/types/shared';

type Props = {
    properties: Paginated<PropertyCardData>;
    filters: SearchFilters;
    selected: SelectedFilters;
    options: FilterLists;
    landing: LandingData | null;
    locked: string[];
    basePath: string;
    seo: SeoData;
};

/** Props that change with a filter or page change (the option lists never do). */
const PARTIAL_PROPS = ['properties', 'filters', 'selected', 'landing', 'seo'];

const SORTS: SortKey[] = [
    'newest',
    'rent_asc',
    'rent_desc',
    'largest',
    'nearest',
];

export default function PropertiesIndex({
    properties,
    filters,
    selected,
    options,
    landing,
    locked,
    basePath,
    seo,
}: Props) {
    const t = useT();
    const { locale } = useLocale();
    const { url, props } = usePage<PageProps>();
    const { banner } = props;
    const { busy, failed, clearFailed } = useNavigationState();
    const [draft, setDraft] = useState<FilterDraft>(() =>
        draftFromFilters(filters, selected),
    );
    const [sheetOpen, setSheetOpen] = useState(false);
    const [syncedUrl, setSyncedUrl] = useState(url);

    // Chips, back/forward or pagination change the server filters: re-sync the form.
    if (syncedUrl !== url) {
        setSyncedUrl(url);
        setDraft(draftFromFilters(filters, selected));
    }

    const chips = buildChips(filters, selected, t, locale, locked);
    const hasGeo = filters.lat !== null && filters.lng !== null;
    const sorts = SORTS.filter((sort) => sort !== 'nearest' || hasGeo);

    const visit = (params: Record<string, string | number>) => {
        router.get(basePath, params, {
            preserveState: true,
            preserveScroll: true,
            only: PARTIAL_PROPS,
        });
    };

    const apply = () => {
        setSheetOpen(false);
        visit(draftToParams(draft, filters.sort));
    };

    const clearAll = () => {
        setSheetOpen(false);
        visit({});
    };

    const removeChip = (chip: FilterChip) => {
        const params = { ...paramsFromFilters(filters, selected) };

        chip.remove.forEach((key) => {
            delete params[key];
        });

        if (chip.remove.includes('lat')) {
            delete params.sort;
        }

        visit(params);
    };

    const changeSort = (sort: SortKey) =>
        visit(paramsFromFilters(filters, selected, sort));

    const heading =
        landing?.heading ?? banner?.title ?? t('discovery.list.title');
    const crumbs = [
        { label: t('nav.home'), href: publicNav.home },
        ...(landing
            ? [
                  { label: t('nav.properties'), href: publicNav.properties },
                  { label: landing.heading },
              ]
            : [{ label: t('nav.properties') }]),
    ];

    const mapParams = new URLSearchParams();

    if (hasGeo) {
        mapParams.set('lat', String(filters.lat));
        mapParams.set('lng', String(filters.lng));
        mapParams.set(
            'radius',
            String(filters.radius ?? props.config.defaultRadius),
        );
    }

    const mapHref = `${publicNav.mapSearch}${mapParams.size ? `?${mapParams.toString()}` : ''}`;

    const total = properties.total;
    const filterCount = chips.length;

    const panel = (idPrefix: string): ReactNode => (
        <FilterPanel
            idPrefix={idPrefix}
            draft={draft}
            onDraftChange={setDraft}
            lists={options}
            selected={selected}
            locked={locked}
            onSubmit={apply}
            onClear={clearAll}
            busy={busy}
        />
    );

    return (
        <>
            <Seo seo={seo} />

            <div className="mx-auto max-w-page px-4 py-6 sm:px-6 lg:px-8">
                <Breadcrumbs items={crumbs} />

                <PageBanner
                    low={!landing}
                    title={heading}
                    subtitle={landing ? landing.intro : banner?.subtitle}
                    lead={
                        locked.includes('category') && filters.category
                            ? buildingForCategory(filters.category)
                            : undefined
                    }
                />

                <div className="mt-5 grid gap-6 lg:grid-cols-[19rem_minmax(0,1fr)] lg:items-start">
                    <aside
                        aria-label={t('discovery.filters.title')}
                        data-tour="filters"
                        className="hidden rounded-card border border-line bg-surface p-5 shadow-card lg:sticky lg:top-20 lg:block lg:max-h-[calc(100dvh-6rem)] lg:overflow-y-auto"
                    >
                        <h2 className="mb-4 text-lg font-semibold text-ink">
                            {t('discovery.filters.title')}
                        </h2>
                        {panel('side')}
                        <div className="mt-8 border-t border-line pt-2">
                            <AdSlot placement="listing_sidebar" />
                        </div>
                    </aside>

                    <section
                        aria-label={t('discovery.results')}
                        aria-busy={busy}
                        className="min-w-0 space-y-4"
                    >
                        <h2 className="sr-only">{t('discovery.results')}</h2>
                        <div
                            data-tour="results"
                            className="flex flex-wrap items-end justify-between gap-3"
                        >
                            <p
                                role="status"
                                aria-live="polite"
                                className="text-base font-medium text-ink"
                            >
                                {busy
                                    ? t('common.loading')
                                    : t('discovery.list.count', {
                                          plural: total,
                                          count: formatNumber(total, locale),
                                      })}
                            </p>

                            <div className="flex flex-wrap items-end gap-2">
                                <Button
                                    variant="outline"
                                    data-tour="filters"
                                    className="lg:hidden"
                                    aria-haspopup="dialog"
                                    leadingIcon={
                                        <SlidersHorizontal
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    }
                                    onClick={() => setSheetOpen(true)}
                                >
                                    {filterCount > 0
                                        ? t('discovery.filters.openWithCount', {
                                              count: filterCount,
                                          })
                                        : t('discovery.filters.open')}
                                </Button>

                                <FormField
                                    label={t('discovery.sort.label')}
                                    id="sort"
                                    className="w-44"
                                >
                                    <Select
                                        value={filters.sort}
                                        onChange={(event) =>
                                            changeSort(
                                                event.target.value as SortKey,
                                            )
                                        }
                                    >
                                        {sorts.map((sort) => (
                                            <option key={sort} value={sort}>
                                                {t(`discovery.sort.${sort}`)}
                                            </option>
                                        ))}
                                    </Select>
                                </FormField>

                                {landing === null ? (
                                    <SaveSearchButton
                                        source="list"
                                        params={paramsFromFilters(
                                            filters,
                                            selected,
                                        )}
                                    />
                                ) : null}

                                {props.settings.map.enabled ? (
                                    <ButtonLink
                                        href={mapHref}
                                        variant="outline"
                                        leadingIcon={
                                            <MapIcon
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                        }
                                    >
                                        {t('discovery.list.viewMap')}
                                    </ButtonLink>
                                ) : null}
                            </div>
                        </div>

                        <ActiveFilters
                            chips={chips}
                            onRemove={removeChip}
                            onClearAll={clearAll}
                        />

                        {failed ? (
                            <Alert
                                tone="danger"
                                title={t('discovery.error.title')}
                                onDismiss={clearFailed}
                            >
                                <p>{t('discovery.error.body')}</p>
                                <Button
                                    className="mt-2"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => router.reload()}
                                >
                                    {t('common.retry')}
                                </Button>
                            </Alert>
                        ) : null}

                        {busy ? (
                            <PropertyCardSkeletonGrid
                                count={6}
                                className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
                            />
                        ) : properties.data.length === 0 ? (
                            <EmptyState
                                art={<PlotScene className="w-52" />}
                                title={
                                    chips.length > 0
                                        ? t('discovery.empty.filteredTitle')
                                        : t('discovery.empty.title')
                                }
                                description={
                                    chips.length > 0
                                        ? t('discovery.empty.filteredBody')
                                        : t('discovery.empty.body')
                                }
                                action={
                                    chips.length > 0 ? (
                                        <Button onClick={clearAll}>
                                            {t('discovery.filters.clearAll')}
                                        </Button>
                                    ) : (
                                        <ButtonLink href={publicNav.home}>
                                            {t('nav.home')}
                                        </ButtonLink>
                                    )
                                }
                            />
                        ) : (
                            <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                {properties.data.map((property, index) => (
                                    <Fragment key={property.id}>
                                        <li
                                            className="animate-slide-in"
                                            style={{
                                                animationDelay: stagger(
                                                    index,
                                                    50,
                                                ),
                                            }}
                                        >
                                            <PropertyCard
                                                property={property}
                                                priority={index < 3}
                                                actions={
                                                    <PropertyCardFavourite
                                                        property={property}
                                                    />
                                                }
                                            />
                                        </li>
                                        {isAdBreak(
                                            index,
                                            properties.data.length,
                                        ) ? (
                                            <AdSlotListItem placement="listing_in_results" />
                                        ) : null}
                                    </Fragment>
                                ))}
                            </ul>
                        )}

                        {busy ? null : (
                            <Pagination
                                links={properties.links}
                                className="pt-2"
                            />
                        )}

                        {landing && landing.related.length > 0 ? (
                            <nav
                                aria-label={landing.relatedTitle}
                                className="border-t border-line pt-6"
                            >
                                <h2 className="text-lg font-semibold text-ink">
                                    {landing.relatedTitle}
                                </h2>
                                <ul className="mt-3 flex flex-wrap gap-2">
                                    {landing.related.map((link) => (
                                        <li key={link.url}>
                                            <AppLink
                                                href={link.url}
                                                className="inline-flex min-h-11 items-center rounded-pill border border-line-strong bg-surface px-4 text-base font-medium text-ink hover:bg-surface-sunken"
                                            >
                                                {link.label}
                                            </AppLink>
                                        </li>
                                    ))}
                                </ul>
                            </nav>
                        ) : null}
                    </section>
                </div>
            </div>

            <Dialog
                open={sheetOpen}
                onClose={() => setSheetOpen(false)}
                title={t('discovery.filters.title')}
                placement="bottom"
                size="lg"
            >
                {panel('sheet')}
            </Dialog>
        </>
    );
}

PropertiesIndex.layout = (page: ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
