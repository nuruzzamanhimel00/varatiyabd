import {
    ArrowUpDown,
    Bike,
    Car,
    ChevronDown,
    ChevronUp,
    Circle,
    Footprints,
    LocateFixed,
    MapPin,
    Navigation,
    Plus,
    Sparkles,
    X,
} from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { LucideIcon } from 'lucide-react';
import type { PointerEvent } from 'react';
import { ShareButton } from '@/components/discovery/ShareButton';
import { PlaceAutocomplete } from '@/components/places/PlaceAutocomplete';
import type { PlaceShortcut } from '@/components/places/PlaceAutocomplete';
import { Alert, Button, Skeleton } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import type { LatLng } from '@/types/discovery';
import type { MapRoute, RoutePoint, TravelMode } from '@/types/map';
import { metresBetween } from './routeMath';
import { TurnIcon } from './TurnIcon';
import { MAX_STOPS } from './useDirections';
import type { Directions } from './useDirections';
import type { ModeChoice } from './useRoutes';
import { useRouteText } from './useRouteText';

const MODES: { id: ModeChoice; icon: LucideIcon }[] = [
    { id: 'best', icon: Sparkles },
    { id: 'car', icon: Car },
    { id: 'walk', icon: Footprints },
    { id: 'bicycle', icon: Bike },
];

const ICON_BUTTON =
    'inline-flex size-11 items-center justify-center rounded-full text-ink hover:bg-surface-sunken';

/** Further than this from the road is worth telling. */
const OFF_ROAD_M = 60;

export type DirectionsPanelProps = {
    directions: Directions;
    /** "Your location" may be used as a point. */
    gps: boolean;
    /** Why the GPS position could not be had, if it was asked for. */
    gpsProblem: string | null;
    /** Start turn-by-turn guidance; absent where it cannot run. */
    onStart?: () => void;
    onShowStep: (spot: LatLng) => void;
    shareUrl: string;
    className?: string;
};

/**
 * Directions: points, ways of travelling, routes and their steps. Beside the map on a
 * computer; on a phone the points float on top and the routes are a sheet at the bottom.
 */
export function DirectionsPanel({
    directions,
    gps,
    gpsProblem,
    onStart,
    onShowStep,
    shareUrl,
    className,
}: DirectionsPanelProps) {
    const t = useT();
    const text = useRouteText();
    const { points, choice, mode, results, routes, chosen } = directions;
    const [expanded, setExpanded] = useState(false);
    const heading = useRef<HTMLHeadingElement>(null);
    const route = routes.at(chosen);
    const result = mode && results ? results[mode] : null;
    const missing = points.findIndex((point) => point === null);
    const last = points.length - 1;
    const destination = points[last];

    // Opened by a button elsewhere on the page: bring keyboard and screen reader here.
    useEffect(() => heading.current?.focus({ preventScroll: true }), []);

    const seconds = (id: ModeChoice): string | null => {
        if (!results) {
            return null;
        }

        const actual = id === 'best' ? (choice === 'best' ? mode : null) : id;

        if (actual === null) {
            return id === 'best' ? '' : '…';
        }

        const { status, routes: found } = results[actual];

        return status === 'loading'
            ? '…'
            : status === 'ready'
              ? text.duration(found[0].duration)
              : '-';
    };

    return (
        <div
            className={cn(
                'pointer-events-none flex flex-col justify-between',
                className,
            )}
        >
            <section
                aria-labelledby="directions-title"
                id="directions-form"
                className="pointer-events-auto relative z-1 border-b border-line bg-surface px-3 pt-2 pb-3 max-lg:m-2 max-lg:rounded-card max-lg:border max-lg:shadow-raised"
            >
                <div className="flex items-center justify-between gap-2 max-lg:absolute max-lg:top-1 max-lg:right-1">
                    {/* The page's own heading makes room for the panel. */}
                    <h1
                        id="directions-title"
                        ref={heading}
                        tabIndex={-1}
                        className="text-lg font-bold text-ink outline-none max-lg:sr-only"
                    >
                        {t('map.dir.title')}
                    </h1>
                    <button
                        type="button"
                        aria-label={t('map.dir.close')}
                        title={t('map.dir.close')}
                        onClick={directions.close}
                        className="inline-flex size-11 items-center justify-center rounded-full text-ink hover:bg-surface-sunken"
                    >
                        <X aria-hidden="true" className="size-5" />
                    </button>
                </div>

                <div
                    role="group"
                    aria-label={t('map.dir.mode')}
                    className="grid grid-cols-4 gap-1 max-lg:me-9"
                >
                    {MODES.map(({ id, icon: Icon }) => (
                        <button
                            key={id}
                            type="button"
                            aria-pressed={choice === id}
                            onClick={() => directions.setChoice(id)}
                            className={cn(
                                'flex min-h-11 flex-col items-center justify-center rounded-control px-1 py-1 text-sm leading-5 font-semibold',
                                choice === id
                                    ? 'bg-brand-100 text-brand-800'
                                    : 'text-ink-muted hover:bg-surface-sunken',
                            )}
                        >
                            <span className="inline-flex items-center gap-1">
                                <Icon
                                    aria-hidden="true"
                                    className="size-4 shrink-0"
                                />
                                {t(`map.dir.${id}`)}
                            </span>
                            <span className="min-h-5 text-xs font-medium tabular-nums">
                                {seconds(id)}
                            </span>
                        </button>
                    ))}
                </div>

                <div className="mt-2 flex items-center gap-1">
                    <ol className="min-w-0 flex-1 space-y-1.5">
                        {points.map((point, index) => (
                            <PointRow
                                key={index}
                                index={index}
                                last={last}
                                point={point}
                                directions={directions}
                                gps={gps}
                            />
                        ))}
                    </ol>
                    <div className="flex shrink-0 flex-col">
                        <button
                            type="button"
                            aria-label={t('map.dir.swap')}
                            title={t('map.dir.swap')}
                            onClick={directions.swap}
                            className={ICON_BUTTON}
                        >
                            <ArrowUpDown
                                aria-hidden="true"
                                className="size-5"
                            />
                        </button>
                        {points.length < MAX_STOPS + 2 && missing === -1 ? (
                            <button
                                type="button"
                                aria-label={t('map.dir.addStop')}
                                title={t('map.dir.addStop')}
                                onClick={directions.addStop}
                                className={ICON_BUTTON}
                            >
                                <Plus aria-hidden="true" className="size-5" />
                            </button>
                        ) : null}
                    </div>
                </div>
            </section>

            <section
                id="directions-sheet"
                aria-label={t('map.dir.route')}
                aria-busy={result?.status === 'loading' || undefined}
                className={cn(
                    'pointer-events-auto flex min-h-0 flex-col bg-surface max-lg:rounded-t-card max-lg:border-t max-lg:border-line max-lg:shadow-raised lg:flex-1',
                    expanded ? 'max-lg:h-[70%]' : 'max-lg:max-h-[42%]',
                )}
            >
                {route ? (
                    <SheetHandle expanded={expanded} onChange={setExpanded} />
                ) : null}
                <div className="min-h-0 space-y-3 overflow-y-auto p-3 lg:p-4">
                    {missing !== -1 ? (
                        <p role="status" className="text-base text-ink-muted">
                            {directions.picking !== null
                                ? t(
                                      missing === last
                                          ? 'map.dir.needEnd'
                                          : 'map.dir.needStart',
                                  )
                                : null}
                            {gpsProblem ? (
                                <span className="mt-1 block text-sm text-warning-fg">
                                    {gpsProblem}
                                </span>
                            ) : null}
                            {missing === 0 && gps && !gpsProblem ? (
                                <Button
                                    className="mt-2 flex"
                                    variant="outline"
                                    leadingIcon={
                                        <LocateFixed
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    }
                                    onClick={() =>
                                        void directions.fromMyLocation(0)
                                    }
                                >
                                    {t('map.dir.yourLocation')}
                                </Button>
                            ) : null}
                        </p>
                    ) : !result || result.status === 'loading' ? (
                        <div role="status" className="space-y-2">
                            <span className="sr-only">
                                {t('map.dir.loading')}
                            </span>
                            <Skeleton className="h-16 w-full" />
                            <Skeleton className="h-16 w-full max-lg:hidden" />
                        </div>
                    ) : result.error ? (
                        <Alert
                            tone={
                                result.error === 'none' ? 'warning' : 'danger'
                            }
                        >
                            <p>{t(`map.dir.error.${result.error}`)}</p>
                            {result.error === 'network' ||
                            result.error === 'rate' ? (
                                <Button
                                    className="mt-2"
                                    size="sm"
                                    variant="outline"
                                    onClick={directions.retry}
                                >
                                    {t('common.retry')}
                                </Button>
                            ) : null}
                        </Alert>
                    ) : null}

                    {route && mode ? (
                        <>
                            <ul className="space-y-2">
                                {routes.map((item, index) => (
                                    <li key={index}>
                                        <RouteCard
                                            route={item}
                                            mode={mode}
                                            fastest={
                                                routes.length > 1 && index === 0
                                            }
                                            active={index === chosen}
                                            onChoose={() =>
                                                directions.choose(index)
                                            }
                                        />
                                    </li>
                                ))}
                            </ul>
                            <div className="flex flex-wrap items-center gap-2">
                                {onStart ? (
                                    <Button
                                        leadingIcon={
                                            <Navigation
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                        }
                                        onClick={onStart}
                                    >
                                        {t('map.dir.go')}
                                    </Button>
                                ) : null}
                                <ShareButton
                                    title={
                                        destination?.name ?? t('map.dir.title')
                                    }
                                    url={shareUrl}
                                />
                            </div>
                            {mode === 'car' ? (
                                <p className="text-sm text-ink-muted">
                                    {t('map.dir.traffic')}
                                </p>
                            ) : null}
                            <OffRoadNote points={points} route={route} />
                            <StepList
                                key={`${mode}-${chosen}`}
                                route={route}
                                onShow={(spot) => {
                                    setExpanded(false);
                                    onShowStep(spot);
                                }}
                            />
                            <p className="text-xs text-ink-muted">
                                {t('map.dir.credit')}
                            </p>
                        </>
                    ) : null}
                </div>
            </section>
        </div>
    );
}

function PointRow({
    index,
    last,
    point,
    directions,
    gps,
}: {
    index: number;
    last: number;
    point: RoutePoint | null;
    directions: Directions;
    gps: boolean;
}) {
    const t = useT();
    const label = t(
        index === 0
            ? 'map.dir.start'
            : index === last
              ? 'map.dir.end'
              : 'map.dir.stop',
    );
    const picking = directions.picking === index;
    const value =
        point === null
            ? ''
            : (point.name ??
              t(
                  point.kind === 'gps'
                      ? 'map.dir.yourLocation'
                      : 'map.pickedLocation',
              ));
    const shortcuts: PlaceShortcut[] = [
        ...(gps
            ? [
                  {
                      id: 'gps',
                      label: t('map.dir.yourLocation'),
                      icon: (
                          <LocateFixed
                              aria-hidden="true"
                              className="mt-0.5 size-5 shrink-0 text-blue-700"
                          />
                      ),
                      onSelect: () => void directions.fromMyLocation(index),
                  },
              ]
            : []),
        {
            id: 'map',
            label: t('map.dir.pickOnMap'),
            icon: (
                <MapPin
                    aria-hidden="true"
                    className="mt-0.5 size-5 shrink-0 text-brand-700"
                />
            ),
            onSelect: () => directions.pickOnMap(index),
        },
    ];

    return (
        <li className="flex items-center gap-2">
            {index === last ? (
                <MapPin
                    aria-hidden="true"
                    className="size-5 shrink-0 text-danger-solid"
                />
            ) : (
                <Circle
                    aria-hidden="true"
                    className="size-5 shrink-0 p-0.5 text-ink-muted"
                />
            )}
            <PlaceAutocomplete
                label={label}
                placeholder={
                    picking && point === null ? t('map.dir.picking') : label
                }
                value={value}
                located
                shortcuts={shortcuts}
                onSelect={(hit) => {
                    if (hit.latitude !== null && hit.longitude !== null) {
                        directions.setPoint(index, {
                            name: hit.name,
                            lat: hit.latitude,
                            lng: hit.longitude,
                            kind: 'place',
                            propertyId: null,
                        });
                    }
                }}
                className={cn(
                    'min-w-0 flex-1 rounded-control',
                    picking && 'ring-2 ring-brand-600',
                )}
            />
            {index > 0 && index < last ? (
                <button
                    type="button"
                    aria-label={t('map.dir.removeStop')}
                    title={t('map.dir.removeStop')}
                    onClick={() => directions.removeStop(index)}
                    className="inline-flex size-11 shrink-0 items-center justify-center rounded-full text-ink-muted hover:bg-surface-sunken"
                >
                    <X aria-hidden="true" className="size-5" />
                </button>
            ) : null}
        </li>
    );
}

const SWIPE_PX = 24;

/** Grip of the phone's bottom sheet: swipe or press to change its size. */
function SheetHandle({
    expanded,
    onChange,
}: {
    expanded: boolean;
    onChange: (expanded: boolean) => void;
}) {
    const t = useT();
    const from = useRef<number | null>(null);
    const swiped = useRef(false);

    const onUp = (event: PointerEvent) => {
        const moved = from.current === null ? 0 : event.clientY - from.current;

        from.current = null;
        swiped.current = Math.abs(moved) > SWIPE_PX;

        if (swiped.current) {
            onChange(moved < 0);
        }
    };

    return (
        <button
            type="button"
            aria-expanded={expanded}
            aria-label={t(expanded ? 'map.dir.collapse' : 'map.dir.expand')}
            onPointerDown={(event) => {
                from.current = event.clientY;
                event.currentTarget.setPointerCapture(event.pointerId);
            }}
            onPointerUp={onUp}
            onClick={() => {
                // The end of a swipe is also a click.
                if (!swiped.current) {
                    onChange(!expanded);
                }

                swiped.current = false;
            }}
            className="flex min-h-8 shrink-0 touch-none items-center justify-center lg:hidden"
        >
            <span className="h-1.5 w-12 rounded-full bg-line-strong" />
        </button>
    );
}

function RouteCard({
    route,
    mode,
    fastest,
    active,
    onChoose,
}: {
    route: MapRoute;
    mode: TravelMode;
    fastest: boolean;
    active: boolean;
    onChoose: () => void;
}) {
    const t = useT();
    const text = useRouteText();
    const Icon = mode === 'car' ? Car : mode === 'walk' ? Footprints : Bike;

    return (
        <button
            type="button"
            aria-pressed={active}
            onClick={onChoose}
            className={cn(
                'flex w-full items-start gap-3 rounded-card border-2 px-3 py-2 text-left',
                active
                    ? 'border-brand-600 bg-brand-50'
                    : 'border-line bg-surface hover:bg-surface-sunken',
            )}
        >
            <Icon
                aria-hidden="true"
                className="mt-1 size-5 shrink-0 text-ink-muted"
            />
            <span className="min-w-0 flex-1">
                <span className="block text-base leading-6 font-semibold break-words text-ink">
                    {route.via.length > 0
                        ? t('map.dir.via', { road: route.via.join(' / ') })
                        : t('map.dir.route')}
                </span>
                {fastest ? (
                    <span className="block text-sm text-ink-muted">
                        {t('map.dir.fastest')}
                    </span>
                ) : null}
            </span>
            <span className="shrink-0 text-right">
                <span className="block text-base leading-6 font-bold text-brand-700">
                    {text.duration(route.duration)}
                </span>
                <span className="block text-sm text-ink-muted">
                    {text.distance(route.distance)}
                </span>
            </span>
        </button>
    );
}

function OffRoadNote({
    points,
    route,
}: {
    points: (RoutePoint | null)[];
    route: MapRoute;
}) {
    const t = useT();
    const text = useRouteText();
    const gap = (point: RoutePoint | null, [lng, lat]: [number, number]) =>
        point ? metresBetween(point, { lat, lng }) : 0;
    const start = gap(points[0], route.geometry[0]);
    const end = gap(
        points[points.length - 1],
        route.geometry[route.geometry.length - 1],
    );

    if (start <= OFF_ROAD_M && end <= OFF_ROAD_M) {
        return null;
    }

    return (
        <p className="text-sm text-ink-muted">
            {start > OFF_ROAD_M
                ? `${t('map.dir.farStart', { distance: text.distance(start) })} `
                : null}
            {end > OFF_ROAD_M
                ? t('map.dir.farEnd', { distance: text.distance(end) })
                : null}
        </p>
    );
}

function StepList({
    route,
    onShow,
}: {
    route: MapRoute;
    onShow: (spot: LatLng) => void;
}) {
    const t = useT();
    const text = useRouteText();
    const id = useId();
    const [open, setOpen] = useState(false);
    const Chevron = open ? ChevronUp : ChevronDown;

    return (
        <div>
            <button
                type="button"
                aria-expanded={open}
                aria-controls={open ? id : undefined}
                onClick={() => setOpen(!open)}
                className="inline-flex min-h-11 items-center gap-2 text-base font-semibold text-brand-700"
            >
                <Chevron aria-hidden="true" className="size-5" />
                {t(open ? 'map.dir.hideSteps' : 'map.dir.steps')}
            </button>
            {open ? (
                <ol id={id} className="divide-y divide-line">
                    {route.steps.map((step, index) => {
                        const [lng, lat] = route.geometry[step.index];

                        return (
                            <li key={index}>
                                <button
                                    type="button"
                                    onClick={() => onShow({ lat, lng })}
                                    className="flex w-full items-start gap-3 py-2.5 text-left hover:bg-surface-sunken"
                                >
                                    <TurnIcon
                                        turn={step.turn}
                                        className="mt-0.5 size-6 shrink-0 text-ink"
                                    />
                                    <span className="min-w-0 flex-1">
                                        <span className="block text-base leading-6 font-medium text-ink">
                                            {text.turn(
                                                step,
                                                index ===
                                                    route.steps.length - 1,
                                            )}
                                        </span>
                                        {step.name ? (
                                            <span className="block text-sm break-words text-ink-muted">
                                                {step.name}
                                            </span>
                                        ) : null}
                                    </span>
                                    {step.distance > 0 ? (
                                        <span className="shrink-0 text-sm text-ink-muted tabular-nums">
                                            {text.distance(step.distance)}
                                        </span>
                                    ) : null}
                                </button>
                            </li>
                        );
                    })}
                </ol>
            ) : null}
        </div>
    );
}
