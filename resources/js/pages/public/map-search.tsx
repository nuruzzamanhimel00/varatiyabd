import { usePage } from '@inertiajs/react';
import {
    List,
    Map as MapIcon,
    MapPin,
    Search,
    SearchX,
    SlidersHorizontal,
    X,
} from 'lucide-react';
import { Fragment, Suspense, lazy, useEffect, useState } from 'react';
import type { KeyboardEvent, ReactNode } from 'react';
import { AdSlotListItem } from '@/components/ads/AdSlot';
import { isAdBreak } from '@/components/ads/isAdBreak';
import { FilterPanel } from '@/components/discovery/FilterPanel';
import {
    draftFromFilters,
    draftToParams,
} from '@/components/discovery/filterParams';
import type { FilterDraft } from '@/components/discovery/filterParams';
import { Seo } from '@/components/discovery/Seo';
import { useIsClient } from '@/components/discovery/useIsClient';
import { PlaceAutocomplete } from '@/components/places/PlaceAutocomplete';
import { placeName } from '@/components/places/placeName';
import { useMapResults } from '@/components/discovery/useMapResults';
import type { MapBounds } from '@/components/map/PropertiesMap';
import { UserLocationControl } from '@/components/map/UserLocationControl';
import { FavouriteSyncProvider } from '@/components/engagement/favouriteSync';
import { PropertyCardFavourite } from '@/components/engagement/PropertyCardFavourite';
import { SaveSearchButton } from '@/components/saved-searches/SaveSearchButton';
import { PropertyCard } from '@/components/property/PropertyCard';
import { PropertyCardSkeletonGrid } from '@/components/property/PropertyCardSkeleton';
import { Alert, Button, Dialog, EmptyState, Skeleton } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { PublicLayout } from '@/layouts/PublicLayout';
import { formatDecimal, formatNumber } from '@/lib/format';
import { localizedHref } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { data as mapData } from '@/routes/map-search';
import type {
    FilterLists,
    LatLng,
    MapProperty,
    SearchFilters,
    SelectedFilters,
    SeoData,
} from '@/types/discovery';
import type { PlaceSuggestion } from '@/types/places';
import type { SharedProps } from '@/types/shared';

const PropertiesMap = lazy(() => import('@/components/map/PropertiesMap'));

type Props = {
    filters: SearchFilters;
    selected: SelectedFilters;
    options: FilterLists;
    markerLimit: number;
    /** The landmark named by `?place=` (verified, public), if any. */
    place: PlaceSuggestion | null;
    seo: SeoData;
};

type Tab = 'list' | 'map';

const PAGE_SIZE = 30;

const EMPTY_LOCATION = {
    division: null,
    district: null,
    upazila: null,
    area: null,
};

function toFixed(value: number): string {
    return value.toFixed(5);
}

export default function MapSearch({
    filters,
    selected,
    options,
    markerLimit,
    place: initialPlace,
    seo,
}: Props) {
    const t = useT();
    const { locale } = useLocale();
    const { config } = usePage<SharedProps>().props;
    const isClient = useIsClient();

    const [applied, setApplied] = useState<FilterDraft>(() =>
        draftFromFilters(filters, selected),
    );
    const [draft, setDraft] = useState<FilterDraft>(applied);
    const [sheetOpen, setSheetOpen] = useState(false);
    const [viewport, setViewport] = useState<MapBounds | null>(null);
    const [pendingBounds, setPendingBounds] = useState<MapBounds | null>(null);
    const [highlightedId, setHighlightedId] = useState<number | null>(null);
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const [tab, setTab] = useState<Tab>('list');
    const [visibleCount, setVisibleCount] = useState(PAGE_SIZE);
    const [attempt, setAttempt] = useState(0);
    const [landmark, setLandmark] = useState<PlaceSuggestion | null>(
        initialPlace,
    );

    const defaultCenter: LatLng = {
        lat: config.map.center[0],
        lng: config.map.center[1],
    };
    const chosenCenter: LatLng | null =
        applied.lat !== null && applied.lng !== null
            ? { lat: applied.lat, lng: applied.lng }
            : null;
    // The landmark only counts while the centre is still on it.
    const activeLandmark =
        landmark &&
        applied.lat === landmark.latitude &&
        applied.lng === landmark.longitude
            ? landmark
            : null;
    const hasLocation = [
        applied.division,
        applied.district,
        applied.upazila,
        applied.area,
    ].some((id) => id !== null);
    const center =
        chosenCenter ?? (hasLocation || viewport ? null : defaultCenter);
    const radius =
        viewport || !center ? null : (applied.radius ?? config.defaultRadius);

    // Query for the data endpoint (the viewport replaces the radius).
    const params: Record<string, string | number> = draftToParams(
        {
            ...applied,
            lat: center?.lat ?? null,
            lng: center?.lng ?? null,
            radius,
        },
        center ? 'nearest' : 'newest',
    );

    if (center) {
        params.lat = Number(toFixed(center.lat));
        params.lng = Number(toFixed(center.lng));
    }

    if (viewport) {
        params.bounds = [
            viewport.south,
            viewport.west,
            viewport.north,
            viewport.east,
        ]
            .map(toFixed)
            .join(',');
    }

    const query = new URLSearchParams(
        Object.entries(params).map(([key, value]) => [key, String(value)]),
    ).toString();
    const results = useMapResults(
        `${localizedHref(mapData.url(), locale)}?${query}`,
        attempt,
    );
    const properties: MapProperty[] = results.data?.data ?? [];
    const loading = results.status === 'loading';

    // Keep the address bar shareable without reloading the page.
    useEffect(() => {
        const shareable = draftToParams(
            applied,
            applied.lat !== null ? 'nearest' : 'newest',
        );
        const search = new URLSearchParams(
            Object.entries(shareable).map(([key, value]) => [
                key,
                String(value),
            ]),
        ).toString();

        const shareableSearch = new URLSearchParams(search);

        if (activeLandmark) {
            shareableSearch.set('place', String(activeLandmark.id));
        }

        const nextSearch = shareableSearch.toString();

        window.history.replaceState(
            window.history.state,
            '',
            `${window.location.pathname}${nextSearch ? `?${nextSearch}` : ''}`,
        );
    }, [applied, activeLandmark?.id]);

    const resetView = () => {
        setViewport(null);
        setPendingBounds(null);
        setSelectedId(null);
        setVisibleCount(PAGE_SIZE);
    };

    const pickCenter = (position: LatLng) => {
        resetView();
        setApplied((previous) => ({
            ...previous,
            ...EMPTY_LOCATION,
            lat: position.lat,
            lng: position.lng,
            radius: previous.radius ?? config.defaultRadius,
        }));
    };

    // Choosing a landmark centres the radius search on it ("near X, 3 km").
    const pickLandmark = (picked: PlaceSuggestion) => {
        resetView();
        setLandmark(picked);
        setApplied((previous) => ({
            ...previous,
            ...EMPTY_LOCATION,
            lat: picked.latitude,
            lng: picked.longitude,
            radius: previous.radius ?? config.defaultRadius,
        }));
    };

    const clearLandmark = () => {
        resetView();
        setLandmark(null);
        setApplied((previous) => ({
            ...previous,
            lat: null,
            lng: null,
            radius: null,
        }));
    };

    /**
     * Centre for a radius: GPS / a picked point wins; otherwise the middle of
     * the chosen area's own listings (areas have no coordinates of their own),
     * and only when nothing is chosen, the default map centre. Never Dhaka for
     * an area elsewhere.
     */
    const radiusCenter = (previous: FilterDraft): LatLng | null => {
        if (previous.lat !== null && previous.lng !== null) {
            return { lat: previous.lat, lng: previous.lng };
        }

        const placed = [
            previous.division,
            previous.district,
            previous.upazila,
            previous.area,
        ].some((id) => id !== null);

        if (!placed) {
            return defaultCenter;
        }

        if (properties.length === 0) {
            return null;
        }

        const latitudes = properties.map((property) => property.latitude);
        const longitudes = properties.map((property) => property.longitude);

        return {
            lat: (Math.min(...latitudes) + Math.max(...latitudes)) / 2,
            lng: (Math.min(...longitudes) + Math.max(...longitudes)) / 2,
        };
    };

    const changeRadius = (km: number) => {
        resetView();
        setApplied((previous) => {
            const origin = radiusCenter(previous);

            return {
                ...previous,
                lat: origin?.lat ?? null,
                lng: origin?.lng ?? null,
                radius: km,
            };
        });
    };

    const applyFilters = () => {
        resetView();

        const placeChanged = (
            ['division', 'district', 'upazila', 'area'] as const
        ).some((key) => draft[key] !== applied[key]);
        const centreUntouched =
            draft.lat === applied.lat && draft.lng === applied.lng;

        // A newly chosen place replaces the previous centre (default / area middle / GPS).
        setApplied(
            placeChanged && centreUntouched
                ? { ...draft, lat: null, lng: null }
                : draft,
        );
        setSheetOpen(false);
    };

    const clearFilters = () => {
        resetView();
        const cleared = draftFromFilters(
            {
                ...filters,
                q: null,
                category: null,
                subcategory: null,
                division: null,
                district: null,
                upazila: null,
                area: null,
                min_rent: null,
                max_rent: null,
                bedrooms: null,
                bathrooms: null,
                furnishing: null,
                tenant_type: null,
                min_size: null,
                max_size: null,
                available_from: null,
                parking: false,
                lift: false,
                verified: false,
                lat: null,
                lng: null,
                radius: null,
            },
            {
                ...selected,
                category: null,
                subcategory: null,
                division: null,
                district: null,
                upazila: null,
                area: null,
            },
        );

        setApplied(cleared);
        setDraft(cleared);
        setSheetOpen(false);
    };

    const select = (id: number, showMap = false) => {
        setSelectedId(id);
        setHighlightedId(id);

        if (showMap) {
            setTab('map');
        }
    };

    // A marker click scrolls the list to its card (and reveals it if paged out).
    useEffect(() => {
        if (selectedId === null) {
            return;
        }

        const index = properties.findIndex(
            (property) => property.id === selectedId,
        );

        if (index >= visibleCount) {
            setVisibleCount(index + 1);
        }

        window.requestAnimationFrame(() => {
            document.getElementById(`map-card-${selectedId}`)?.scrollIntoView({
                block: 'nearest',
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)')
                    .matches
                    ? 'auto'
                    : 'smooth',
            });
        });
    }, [selectedId]);

    const next = config.radiusOptions.find((km) => km > (radius ?? 0));
    const total = results.data?.meta.total ?? 0;
    const truncated = results.data?.meta.truncated ?? false;

    const onTabKeyDown = (event: KeyboardEvent) => {
        const tabs: Tab[] = ['list', 'map'];
        const index = tabs.indexOf(tab);
        let nextIndex: number | null = null;

        if (event.key === 'ArrowRight') {
            nextIndex = (index + 1) % tabs.length;
        } else if (event.key === 'ArrowLeft') {
            nextIndex = (index - 1 + tabs.length) % tabs.length;
        } else if (event.key === 'Home') {
            nextIndex = 0;
        } else if (event.key === 'End') {
            nextIndex = tabs.length - 1;
        }

        if (nextIndex === null) {
            return;
        }

        event.preventDefault();
        const nextTab = tabs[nextIndex];
        setTab(nextTab);
        window.requestAnimationFrame(() =>
            document.getElementById(`tab-${nextTab}`)?.focus(),
        );
    };

    const tabButton = (value: Tab, label: string, icon: ReactNode) => (
        <button
            type="button"
            role="tab"
            id={`tab-${value}`}
            aria-selected={tab === value}
            aria-controls={`panel-${value}`}
            tabIndex={tab === value ? 0 : -1}
            onClick={() => setTab(value)}
            onKeyDown={onTabKeyDown}
            className={cn(
                'inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-pill px-4 text-base font-semibold',
                tab === value
                    ? 'bg-brand-600 text-white'
                    : 'text-ink-muted hover:bg-surface-sunken',
            )}
        >
            {icon}
            {label}
        </button>
    );

    const mapFit = viewport ? 'none' : center && radius ? 'circle' : 'markers';
    const fitKey =
        mapFit === 'circle'
            ? `${center?.lat}:${center?.lng}:${radius}`
            : results.version;

    const list = (
        <div aria-busy={loading} className="space-y-4">
            <h2 className="sr-only">{t('a11y.results')}</h2>
            <div className="space-y-1">
                <p
                    role="status"
                    aria-live="polite"
                    className="text-base font-semibold text-ink"
                >
                    {loading && results.data === null
                        ? t('common.loading')
                        : t('discovery.map.count', {
                              plural: total,
                              count: formatNumber(total, locale),
                          })}
                </p>
                {!viewport && !chosenCenter && !hasLocation ? (
                    <p className="text-sm text-ink-muted">
                        {t('discovery.map.defaultCenterNote')}
                    </p>
                ) : null}
                {truncated ? (
                    <p className="text-sm text-warning-fg">
                        {t('discovery.map.truncated', {
                            shown: formatNumber(markerLimit, locale),
                        })}
                    </p>
                ) : null}
                {viewport ? (
                    <p className="flex flex-wrap items-center gap-2 text-sm text-ink-muted">
                        {t('discovery.map.viewportMode')}
                        <button
                            type="button"
                            onClick={() => {
                                resetView();
                                setApplied((previous) => ({ ...previous }));
                            }}
                            className="inline-flex min-h-11 items-center font-semibold text-brand-700 underline underline-offset-4"
                        >
                            {t('discovery.map.viewportReset')}
                        </button>
                    </p>
                ) : null}
            </div>

            {results.status === 'error' ? (
                <Alert tone="danger" title={t('discovery.error.title')}>
                    <p>
                        {t(
                            `discovery.map.error.${results.errorKind ?? 'network'}`,
                        )}
                    </p>
                    <Button
                        className="mt-2"
                        size="sm"
                        variant="outline"
                        onClick={() => setAttempt((value) => value + 1)}
                    >
                        {t('common.retry')}
                    </Button>
                </Alert>
            ) : null}

            {results.data === null && results.status !== 'error' ? (
                <PropertyCardSkeletonGrid count={3} className="space-y-4" />
            ) : properties.length === 0 && results.status === 'ready' ? (
                <EmptyState
                    icon={<SearchX />}
                    headingAs="h2"
                    title={t('discovery.map.emptyTitle')}
                    description={
                        next && radius
                            ? t('discovery.map.emptyWiden')
                            : t('discovery.map.emptyFilters')
                    }
                    action={
                        next && radius ? (
                            <Button onClick={() => changeRadius(next)}>
                                {t('discovery.map.widen', {
                                    km: formatDecimal(next, locale, 0),
                                })}
                            </Button>
                        ) : (
                            <Button onClick={clearFilters}>
                                {t('discovery.filters.clearAll')}
                            </Button>
                        )
                    }
                />
            ) : (
                <>
                    <ul className={cn('space-y-4', loading && 'opacity-60')}>
                        {properties
                            .slice(0, visibleCount)
                            .map((property, index, shown) => (
                                <Fragment key={property.id}>
                                    <li>
                                        <PropertyCard
                                            id={`map-card-${property.id}`}
                                            property={property}
                                            highlighted={
                                                property.id === highlightedId
                                            }
                                            onMouseEnter={() =>
                                                setHighlightedId(property.id)
                                            }
                                            onMouseLeave={() =>
                                                setHighlightedId(null)
                                            }
                                            onFocus={() =>
                                                setHighlightedId(property.id)
                                            }
                                            onBlur={() =>
                                                setHighlightedId(null)
                                            }
                                            actions={
                                                <div className="flex items-center gap-2">
                                                    <PropertyCardFavourite
                                                        property={property}
                                                    />
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            select(
                                                                property.id,
                                                                true,
                                                            )
                                                        }
                                                        aria-label={t(
                                                            'discovery.map.showOnMap',
                                                            {
                                                                title: property.title,
                                                            },
                                                        )}
                                                        className="inline-flex size-11 items-center justify-center rounded-full bg-surface/95 text-brand-700 shadow-card hover:bg-surface"
                                                    >
                                                        <MapPin
                                                            aria-hidden="true"
                                                            className="size-5"
                                                        />
                                                    </button>
                                                </div>
                                            }
                                        />
                                    </li>
                                    {isAdBreak(index, shown.length) ? (
                                        <AdSlotListItem placement="listing_in_results" />
                                    ) : null}
                                </Fragment>
                            ))}
                    </ul>
                    {properties.length > visibleCount ? (
                        <Button
                            variant="outline"
                            fullWidth
                            onClick={() =>
                                setVisibleCount((count) => count + PAGE_SIZE)
                            }
                        >
                            {t('discovery.map.showMore')}
                        </Button>
                    ) : null}
                </>
            )}
        </div>
    );

    return (
        <FavouriteSyncProvider>
            <Seo seo={seo} />

            <div className="flex flex-col lg:h-[calc(100dvh-4rem)]">
                <div className="border-b border-line bg-surface px-4 py-3 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-3">
                        <h1 className="text-xl leading-snug font-bold text-ink">
                            {t('discovery.map.title')}
                        </h1>

                        <UserLocationControl
                            onLocated={pickCenter}
                            onFailed={() => {
                                setDraft(applied);
                                setSheetOpen(true);
                            }}
                        />

                        <Button
                            variant="outline"
                            aria-haspopup="dialog"
                            leadingIcon={
                                <SlidersHorizontal
                                    aria-hidden="true"
                                    className="size-5"
                                />
                            }
                            onClick={() => {
                                setDraft(applied);
                                setSheetOpen(true);
                            }}
                        >
                            {t('discovery.map.filtersAndPlace')}
                        </Button>

                        <SaveSearchButton
                            source="map"
                            params={viewport ? draftToParams(applied) : params}
                        />

                        <div
                            role="group"
                            aria-label={t('discovery.filters.radius')}
                            className="flex flex-wrap items-center gap-1.5"
                        >
                            {config.radiusOptions.map((km) => {
                                const active = radius === km;

                                return (
                                    <button
                                        key={km}
                                        type="button"
                                        aria-pressed={active}
                                        onClick={() => changeRadius(km)}
                                        className={cn(
                                            'inline-flex min-h-11 min-w-11 items-center justify-center rounded-pill border px-3 text-base font-medium tabular-nums',
                                            active
                                                ? 'border-brand-600 bg-brand-600 text-white'
                                                : 'border-line-strong bg-surface text-ink hover:bg-surface-sunken',
                                        )}
                                    >
                                        {t('discovery.filters.radiusOption', {
                                            km: formatDecimal(km, locale, 0),
                                        })}
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    <div className="mt-3 flex flex-wrap items-center gap-3">
                        <PlaceAutocomplete
                            onSelect={pickLandmark}
                            className="w-full sm:max-w-sm"
                        />
                        {activeLandmark ? (
                            <p
                                role="status"
                                className="inline-flex min-h-11 max-w-full items-center gap-2 rounded-pill bg-brand-100 py-1 ps-4 pe-1 text-base font-medium text-brand-800"
                            >
                                <span className="min-w-0 break-words">
                                    {t('places.near', {
                                        name: placeName(activeLandmark, locale),
                                        km: formatDecimal(
                                            radius ?? config.defaultRadius,
                                            locale,
                                            0,
                                        ),
                                    })}
                                </span>
                                <button
                                    type="button"
                                    onClick={clearLandmark}
                                    aria-label={t('places.nearClear')}
                                    className="inline-flex size-9 shrink-0 items-center justify-center rounded-full hover:bg-brand-200"
                                >
                                    <X aria-hidden="true" className="size-4" />
                                </button>
                            </p>
                        ) : null}
                    </div>
                </div>

                <div
                    role="tablist"
                    aria-label={t('discovery.map.viewSwitch')}
                    className="flex gap-2 border-b border-line bg-surface px-4 py-2 lg:hidden"
                >
                    {tabButton(
                        'list',
                        t('discovery.map.tabList'),
                        <List aria-hidden="true" className="size-5" />,
                    )}
                    {tabButton(
                        'map',
                        t('discovery.map.tabMap'),
                        <MapIcon aria-hidden="true" className="size-5" />,
                    )}
                </div>

                <div className="grid min-h-0 flex-1 lg:grid-cols-[26rem_minmax(0,1fr)]">
                    <section
                        id="panel-list"
                        role="tabpanel"
                        aria-labelledby="tab-list"
                        aria-label={t('discovery.map.results')}
                        className={cn(
                            'min-h-0 overflow-y-auto bg-surface-muted p-4',
                            tab === 'list' ? 'block' : 'hidden',
                            'lg:block',
                        )}
                    >
                        {list}
                    </section>

                    <section
                        id="panel-map"
                        role="tabpanel"
                        aria-labelledby="tab-map"
                        aria-label={t('discovery.map.mapLabel')}
                        className={cn(
                            'relative h-[70dvh] lg:h-auto',
                            tab === 'map' ? 'block' : 'hidden',
                            'lg:block',
                        )}
                    >
                        <div className="absolute inset-0">
                            {isClient ? (
                                <Suspense
                                    fallback={
                                        <Skeleton className="size-full rounded-none" />
                                    }
                                >
                                    <PropertiesMap
                                        className="h-full rounded-none"
                                        properties={properties}
                                        highlightedId={highlightedId}
                                        selectedId={selectedId}
                                        onHighlight={setHighlightedId}
                                        onSelect={(id) => select(id)}
                                        center={center}
                                        landmark={
                                            activeLandmark
                                                ? {
                                                      lat: activeLandmark.latitude,
                                                      lng: activeLandmark.longitude,
                                                      name: placeName(
                                                          activeLandmark,
                                                          locale,
                                                      ),
                                                  }
                                                : null
                                        }
                                        radiusKm={radius}
                                        fit={mapFit}
                                        fitKey={fitKey}
                                        visible={tab === 'map'}
                                        onPickCenter={pickCenter}
                                        onMoved={setPendingBounds}
                                    />
                                </Suspense>
                            ) : (
                                <Skeleton className="size-full rounded-none" />
                            )}
                        </div>

                        {pendingBounds ? (
                            <div className="absolute top-3 left-1/2 z-10 -translate-x-1/2">
                                <Button
                                    leadingIcon={
                                        <Search
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    }
                                    className="shadow-raised"
                                    onClick={() => {
                                        setViewport(pendingBounds);
                                        setPendingBounds(null);
                                        setSelectedId(null);
                                    }}
                                >
                                    {t('discovery.map.searchThisArea')}
                                </Button>
                            </div>
                        ) : null}

                        {loading ? (
                            <p className="absolute right-3 bottom-8 z-10 rounded-pill bg-surface px-3 py-1 text-sm font-medium text-ink shadow-card">
                                {t('common.loading')}
                            </p>
                        ) : null}
                    </section>
                </div>
            </div>

            <Dialog
                open={sheetOpen}
                onClose={() => setSheetOpen(false)}
                title={t('discovery.map.filtersAndPlace')}
                placement="bottom"
                size="lg"
            >
                <FilterPanel
                    idPrefix="map"
                    draft={draft}
                    onDraftChange={setDraft}
                    lists={options}
                    selected={selected}
                    locked={[]}
                    onSubmit={applyFilters}
                    onClear={clearFilters}
                />
            </Dialog>
        </FavouriteSyncProvider>
    );
}

MapSearch.layout = (page: ReactNode) => (
    <PublicLayout hideFooter>{page}</PublicLayout>
);
