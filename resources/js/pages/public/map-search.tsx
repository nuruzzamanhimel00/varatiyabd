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
import {
    isGeolocationFailure,
    useGeolocation,
} from '@/components/discovery/useGeolocation';
import type { LocatedPosition } from '@/components/discovery/useGeolocation';
import { useIsClient } from '@/components/discovery/useIsClient';
import { PlaceAutocomplete } from '@/components/places/PlaceAutocomplete';
import { placeName } from '@/components/places/placeName';
import { useMapFetch } from '@/components/discovery/useMapFetch';
import { useMapList } from '@/components/discovery/useMapList';
import { usePropertyCard } from '@/components/discovery/usePropertyCard';
import { DirectionsPanel } from '@/components/map/directions/DirectionsPanel';
import { useDirections } from '@/components/map/directions/useDirections';
import type { MapBounds } from '@/components/map/PropertiesMap';
import { UserLocationControl } from '@/components/map/UserLocationControl';
import { FavouriteSyncProvider } from '@/components/engagement/favouriteSync';
import { PropertyCardFavourite } from '@/components/engagement/PropertyCardFavourite';
import { SaveSearchButton } from '@/components/saved-searches/SaveSearchButton';
import { PropertyCard } from '@/components/property/PropertyCard';
import { PropertyCardSkeletonGrid } from '@/components/property/PropertyCardSkeleton';
import {
    Alert,
    Button,
    Checkbox,
    Dialog,
    EmptyState,
    Skeleton,
} from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { PublicLayout } from '@/layouts/PublicLayout';
import { formatDecimal, formatNumber } from '@/lib/format';
import { localizedHref } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { data as mapData, markers as mapMarkers } from '@/routes/map-search';
import type {
    FilterLists,
    LatLng,
    SearchFilters,
    SelectedFilters,
    SeoData,
} from '@/types/discovery';
import type {
    DirectionsTarget,
    MapMarkersResponse,
    MapPageConfig,
    MapPoint,
    MapRoute,
    MapSearchHit,
    RoutePoint,
    TravelMode,
} from '@/types/map';
import type { PlaceSuggestion } from '@/types/places';
import type { SharedProps } from '@/types/shared';

const PropertiesGlMap = lazy(
    () => import('@/components/map/gl/PropertiesGlMap'),
);

type Props = {
    filters: SearchFilters;
    selected: SelectedFilters;
    options: FilterLists;
    map: MapPageConfig;
    /** The landmark named by `?place=` (verified, public), if any. */
    place: PlaceSuggestion | null;
    /** Where a directions link (`?to=`) leads, if this is one. */
    directions: DirectionsTarget | null;
    seo: SeoData;
};

type Tab = 'list' | 'map';

/** A chosen point to search around: a landmark (with its id), a road or an address. */
type Spot = LatLng & { id: number | null; name: string };

type Region = Extract<MapSearchHit, { kind: 'region' }>;

/** Following every pan needs a calmer pace than a single click does. */
const FOLLOW_DELAY_MS = 600;

const NO_POINTS: MapPoint[] = [];

function ignoreMove(): void {}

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
    map,
    place: initialPlace,
    directions: initialDirections,
    seo,
}: Props) {
    const t = useT();
    const { locale } = useLocale();
    const { config, settings } = usePage<SharedProps>().props;
    const geolocation = useGeolocation();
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
    const [attempt, setAttempt] = useState(0);
    const [userPosition, setUserPosition] = useState<LocatedPosition | null>(
        null,
    );
    const [landmark, setLandmark] = useState<Spot | null>(() =>
        initialPlace
            ? {
                  id: initialPlace.id,
                  name: placeName(initialPlace, locale),
                  lat: initialPlace.latitude,
                  lng: initialPlace.longitude,
              }
            : null,
    );
    const [region, setRegion] = useState<Region | null>(null);
    const [followMoves, setFollowMoves] = useState(false);
    const [stepSpot, setStepSpot] = useState<LatLng | null>(null);
    const [noGuidance, setNoGuidance] = useState(false);
    const [trip, setTrip] = useState<{
        route: MapRoute;
        mode: TravelMode;
        points: RoutePoint[];
    } | null>(null);

    const locate = async (): Promise<LocatedPosition | null> => {
        const position = settings.map.gps_enabled
            ? await geolocation.locate()
            : null;

        if (position) {
            setUserPosition(position);
        }

        return position;
    };

    const directions = useDirections({
        initial: initialDirections,
        position: userPosition,
        locate,
    });
    const destination = directions.open
        ? directions.points[directions.points.length - 1]
        : null;
    // The link says where to and how, never where from: that may be the visitor's own position.
    const linkQuery: Record<string, string> = destination
        ? {
              to: destination.propertyId
                  ? String(destination.propertyId)
                  : `${toFixed(destination.lat)},${toFixed(destination.lng)}`,
              ...(destination.propertyId || !destination.name
                  ? {}
                  : { to_name: destination.name.slice(0, 80) }),
              ...(directions.choice === 'best'
                  ? {}
                  : { mode: directions.choice }),
          }
        : {};
    const linkParams = new URLSearchParams(
        destination?.kind === 'gps' ? {} : linkQuery,
    ).toString();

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
        landmark && applied.lat === landmark.lat && applied.lng === landmark.lng
            ? landmark
            : null;
    // Likewise the searched-for area, while the filters still name it.
    const activeRegion =
        region &&
        applied.lat === null &&
        (['division', 'district', 'upazila', 'area'] as const).every(
            (level) => applied[level] === region[level],
        )
            ? region
            : null;
    const regionCenter: LatLng | null =
        activeRegion?.latitude != null && activeRegion.longitude != null
            ? { lat: activeRegion.latitude, lng: activeRegion.longitude }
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
    const delay = followMoves && viewport ? FOLLOW_DELAY_MS : undefined;
    const list = useMapList(
        `${localizedHref(mapData.url(), locale)}?${query}`,
        attempt,
        delay,
    );
    const markers = useMapFetch<MapMarkersResponse>(
        `${localizedHref(mapMarkers.url(), locale)}?${query}`,
        attempt,
        delay,
    );
    const properties = list.items ?? [];
    const points = markers.data?.data ?? [];
    const loading = list.status === 'loading' || markers.status === 'loading';
    // Nothing to keep on screen while loading: show placeholders, not "0 properties".
    const waiting = list.status === 'loading' && properties.length === 0;
    const errorKind = list.errorKind ?? markers.errorKind;

    // A marker can be chosen before the list has reached its card: show that card on top.
    const chosen = usePropertyCard(selectedId, properties);
    const pinned =
        chosen.card &&
        !properties.some((property) => property.id === chosen.card.id)
            ? chosen.card
            : null;
    const pinnedId = pinned?.id ?? null;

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

        if (activeLandmark?.id) {
            shareableSearch.set('place', String(activeLandmark.id));
        }

        for (const [key, value] of new URLSearchParams(linkParams)) {
            shareableSearch.set(key, value);
        }

        const nextSearch = shareableSearch.toString();

        window.history.replaceState(
            window.history.state,
            '',
            `${window.location.pathname}${nextSearch ? `?${nextSearch}` : ''}`,
        );
    }, [applied, activeLandmark?.id, linkParams]);

    const resetView = () => {
        setViewport(null);
        setPendingBounds(null);
        setSelectedId(null);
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
    const pickHit = (hit: MapSearchHit) => {
        // An area is a filter: everything in it, whatever its shape.
        if (hit.kind === 'region') {
            resetView();
            setLandmark(null);
            setRegion(hit);
            setApplied((previous) => ({
                ...previous,
                division: hit.division,
                district: hit.district,
                upazila: hit.upazila,
                area: hit.area,
                lat: null,
                lng: null,
                radius: null,
            }));

            return;
        }

        const point = { lat: hit.latitude, lng: hit.longitude };

        setLandmark({
            ...point,
            id: hit.kind === 'place' ? hit.id : null,
            name: hit.name,
        });
        pickCenter(point);
    };

    const clearRegion = () => {
        resetView();
        setRegion(null);
        setApplied((previous) => ({ ...previous, ...EMPTY_LOCATION }));
    };

    const searchBounds = (bounds: MapBounds) => {
        setViewport(bounds);
        setPendingBounds(null);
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

        if (points.length === 0) {
            return regionCenter;
        }

        const latitudes = points.map((point) => point.lat);
        const longitudes = points.map((point) => point.lng);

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

    const locateMe = async () => {
        const position = await locate();

        if (position) {
            pickCenter(position);
        } else if (document.fullscreenElement === null) {
            // GPS is not usable: open the manual way to choose a place.
            setDraft(applied);
            setSheetOpen(true);
        }
    };

    const showDirections = (target: RoutePoint) => {
        setTab('map');
        setStepSpot(null);
        directions.openTo(target);
    };

    const searchNear = (spot: Spot) => {
        directions.close();
        setLandmark(spot);
        pickCenter(spot);
    };

    const start = () => {
        const route = directions.routes.at(directions.chosen);
        const points = directions.points.filter((point) => point !== null);

        if (route && directions.mode) {
            setTrip({ route, mode: directions.mode, points });
        }
    };

    const select = (id: number | null, showMap = false) => {
        setSelectedId(id);
        setHighlightedId(id);

        if (showMap) {
            setTab('map');
        }
    };

    // A marker click scrolls the list to its card.
    useEffect(() => {
        if (selectedId === null) {
            return;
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
    }, [selectedId, pinnedId]);

    const next = config.radiusOptions.find((km) => km > (radius ?? 0));
    const total = list.total;
    const truncated = markers.data?.meta.truncated ?? false;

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

    const mapFit =
        directions.open || viewport
            ? 'none'
            : center && radius
              ? 'circle'
              : 'markers';
    const fitKey =
        mapFit === 'circle'
            ? `${center?.lat}:${center?.lng}:${radius}`
            : markers.version;

    const listPanel = (
        <div aria-busy={loading} className="space-y-4">
            <h2 className="sr-only">{t('a11y.results')}</h2>
            <div className="space-y-1">
                <p
                    role="status"
                    aria-live="polite"
                    className="text-base font-semibold text-ink"
                >
                    {waiting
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
                            shown: formatNumber(points.length, locale),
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

            {errorKind ? (
                <Alert tone="danger" title={t('discovery.error.title')}>
                    <p>{t(`discovery.map.error.${errorKind}`)}</p>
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

            {waiting ? (
                <PropertyCardSkeletonGrid count={3} className="space-y-4" />
            ) : properties.length === 0 && list.status === 'ready' ? (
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
                        {(pinned ? [pinned, ...properties] : properties).map(
                            (property, index, shown) => (
                                <Fragment key={property.id}>
                                    <li>
                                        {property.id === pinnedId ? (
                                            <p className="mb-1.5 text-sm font-medium text-ink-muted">
                                                {t('map.selectedListing')}
                                            </p>
                                        ) : null}
                                        <PropertyCard
                                            id={`map-card-${property.id}`}
                                            property={property}
                                            highlighted={
                                                property.id === highlightedId ||
                                                property.id === selectedId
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
                            ),
                        )}
                    </ul>
                    {list.moreStatus === 'error' ? (
                        <p role="alert" className="text-base text-danger-fg">
                            {t('discovery.map.error.network')}
                        </p>
                    ) : null}
                    {list.hasMore ? (
                        <Button
                            variant="outline"
                            fullWidth
                            loading={list.moreStatus === 'loading'}
                            onClick={list.loadMore}
                        >
                            {t('discovery.map.showMore')}
                        </Button>
                    ) : null}
                </>
            )}
        </div>
    );

    const overlay = (
        <>
            <div className="flex flex-wrap items-center gap-2">
                <Checkbox
                    wrapperClassName="pointer-events-auto items-center gap-2 rounded-pill bg-surface py-0 ps-2.5 pe-4 shadow-card"
                    className="mt-0"
                    label={t('map.followMoves')}
                    checked={followMoves}
                    onChange={(event) => {
                        setFollowMoves(event.target.checked);

                        if (event.target.checked && pendingBounds) {
                            searchBounds(pendingBounds);
                        }
                    }}
                />
                {pendingBounds && !followMoves ? (
                    <Button
                        leadingIcon={
                            <Search aria-hidden="true" className="size-5" />
                        }
                        className="pointer-events-auto shadow-raised"
                        onClick={() => {
                            searchBounds(pendingBounds);
                            setSelectedId(null);
                        }}
                    >
                        {t('discovery.map.searchThisArea')}
                    </Button>
                ) : null}
                {loading ? (
                    <p className="rounded-pill bg-surface px-3 py-1 text-sm font-medium text-ink shadow-card">
                        {t('common.loading')}
                    </p>
                ) : null}
            </div>
        </>
    );

    return (
        <FavouriteSyncProvider>
            <Seo seo={seo} />

            <div className="flex flex-col lg:h-[calc(100dvh-4rem)]">
                <div
                    className={cn(
                        'border-b border-line bg-surface px-4 py-3 sm:px-6 lg:px-8',
                        directions.open && 'hidden',
                    )}
                >
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-3">
                        <h1 className="text-xl leading-snug font-bold text-ink">
                            {t('discovery.map.title')}
                        </h1>

                        {settings.map.gps_enabled ? (
                            <UserLocationControl
                                status={geolocation.status}
                                onLocate={() => void locateMe()}
                                onDismiss={geolocation.reset}
                            />
                        ) : null}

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
                            onSelect={pickHit}
                            className="w-full sm:max-w-sm"
                        />
                        {activeLandmark ? (
                            <p
                                role="status"
                                className="inline-flex min-h-11 max-w-full items-center gap-2 rounded-pill bg-brand-100 py-1 ps-4 pe-1 text-base font-medium text-brand-800"
                            >
                                <span className="min-w-0 break-words">
                                    {t('places.near', {
                                        name: activeLandmark.name,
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
                        {activeRegion ? (
                            <p
                                role="status"
                                className="inline-flex min-h-11 max-w-full items-center gap-2 rounded-pill bg-brand-100 py-1 ps-4 pe-1 text-base font-medium text-brand-800"
                            >
                                <span className="min-w-0 break-words">
                                    {activeRegion.name}
                                </span>
                                <button
                                    type="button"
                                    onClick={clearRegion}
                                    aria-label={t('map.search.regionClear')}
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
                    className={cn(
                        'flex gap-2 border-b border-line bg-surface px-4 py-2 lg:hidden',
                        directions.open && 'hidden',
                    )}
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

                <div className="relative grid min-h-0 flex-1 lg:grid-cols-[26rem_minmax(0,1fr)]">
                    {directions.open && !trip ? (
                        <DirectionsPanel
                            directions={directions}
                            gps={settings.map.gps_enabled}
                            gpsProblem={
                                isGeolocationFailure(geolocation.status)
                                    ? t(`discovery.geo.${geolocation.status}`)
                                    : null
                            }
                            onStart={
                                settings.map.gps_enabled && !noGuidance
                                    ? start
                                    : undefined
                            }
                            onShowStep={setStepSpot}
                            shareUrl={
                                isClient
                                    ? `${window.location.origin}${window.location.pathname}?${linkParams}`
                                    : ''
                            }
                            className="absolute inset-0 z-20 lg:static lg:z-auto lg:min-h-0"
                        />
                    ) : null}
                    <section
                        id="panel-list"
                        role="tabpanel"
                        aria-labelledby="tab-list"
                        aria-label={t('discovery.map.results')}
                        className={cn(
                            'min-h-0 overflow-y-auto bg-surface-muted p-4',
                            tab === 'list' ? 'block' : 'hidden',
                            directions.open ? 'hidden' : 'lg:block',
                        )}
                    >
                        {listPanel}
                    </section>

                    <section
                        id="panel-map"
                        role="tabpanel"
                        aria-labelledby="tab-map"
                        aria-label={t('discovery.map.mapLabel')}
                        className={cn(
                            tab === 'map' || directions.open
                                ? 'block'
                                : 'hidden',
                            'lg:block',
                            // Guidance takes the whole window, also over the site's header.
                            trip
                                ? 'fixed inset-0 z-50'
                                : directions.open
                                  ? 'relative h-[calc(100dvh-4rem)] lg:h-auto'
                                  : 'relative h-[70dvh] lg:h-auto',
                        )}
                    >
                        <div className="absolute inset-0">
                            {isClient ? (
                                <Suspense
                                    fallback={
                                        <Skeleton className="size-full rounded-none" />
                                    }
                                >
                                    <PropertiesGlMap
                                        map={map}
                                        userPosition={userPosition}
                                        onLocate={
                                            settings.map.gps_enabled
                                                ? () => void locateMe()
                                                : undefined
                                        }
                                        geoStatus={geolocation.status}
                                        className="h-full rounded-none"
                                        points={
                                            directions.open ? NO_POINTS : points
                                        }
                                        cards={properties}
                                        placeCenter={regionCenter}
                                        highlightedId={highlightedId}
                                        selectedId={selectedId}
                                        onHighlight={setHighlightedId}
                                        onSelect={select}
                                        center={directions.open ? null : center}
                                        landmark={
                                            directions.open
                                                ? null
                                                : activeLandmark
                                        }
                                        radiusKm={radius}
                                        fit={mapFit}
                                        fitKey={fitKey}
                                        visible={
                                            tab === 'map' || directions.open
                                        }
                                        onPickCenter={
                                            directions.open
                                                ? directions.pick
                                                : pickCenter
                                        }
                                        onMoved={
                                            directions.open
                                                ? ignoreMove
                                                : followMoves
                                                  ? searchBounds
                                                  : setPendingBounds
                                        }
                                        overlay={
                                            directions.open ? null : overlay
                                        }
                                        picking={
                                            directions.open &&
                                            directions.picking !== null
                                        }
                                        route={
                                            directions.open
                                                ? {
                                                      points: directions.points,
                                                      routes: directions.routes,
                                                      chosen: directions.chosen,
                                                      mode: directions.mode,
                                                      onChoose:
                                                          directions.choose,
                                                      focus: stepSpot,
                                                  }
                                                : null
                                        }
                                        navigation={
                                            trip
                                                ? {
                                                      ...trip,
                                                      onEnd: () =>
                                                          setTrip(null),
                                                  }
                                                : null
                                        }
                                        onDirections={
                                            map.directions
                                                ? showDirections
                                                : undefined
                                        }
                                        onSearchNear={searchNear}
                                        onUnsupported={() =>
                                            setNoGuidance(true)
                                        }
                                    />
                                </Suspense>
                            ) : (
                                <Skeleton className="size-full rounded-none" />
                            )}
                        </div>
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
