import type { MapLibreEvent } from 'maplibre-gl';
import {
    Bike,
    Compass,
    Flag,
    LocateFixed,
    Navigation2,
    Route,
    TriangleAlert,
    Volume2,
    VolumeX,
    X,
} from 'lucide-react';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { translate } from '@/i18n';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { MapRoute, RoutePoint, TravelMode } from '@/types/map';
import { announcement } from '../directions/guidance';
import { splitLine } from '../directions/routeMath';
import { TurnIcon } from '../directions/TurnIcon';
import { useNavigation } from '../directions/useNavigation';
import { routeText, useRouteText } from '../directions/useRouteText';
import { useVoice } from '../directions/useVoice';
import { useWakeLock } from '../directions/useWakeLock';
import { prefersReducedMotion, useGlMap } from './GlMapContext';
import { GlMarker } from './GlMarker';
import { RouteLines, RoutePins } from './RouteLayer';

const TILT = 60;
const ZOOM: Record<TravelMode, number> = { car: 17, bicycle: 17.5, walk: 18 };

export type NavigationViewProps = {
    route: MapRoute;
    mode: TravelMode;
    points: RoutePoint[];
    onEnd: () => void;
};

function RoundButton({
    label,
    onClick,
    pressed,
    children,
}: {
    label: string;
    onClick: () => void;
    pressed?: boolean;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            title={label}
            aria-pressed={pressed}
            onClick={onClick}
            className="pointer-events-auto inline-flex size-12 items-center justify-center rounded-full border border-line bg-surface text-ink shadow-raised hover:bg-surface-sunken"
        >
            {children}
        </button>
    );
}

/** The traveller, lying on the map and pointing the way they go. */
function Vehicle({ mode }: { mode: TravelMode }) {
    if (mode === 'car') {
        return (
            <svg viewBox="0 0 40 72" className="h-16 w-9 drop-shadow-lg">
                <rect
                    x="3"
                    y="2"
                    width="34"
                    height="68"
                    rx="13"
                    fill="#15803d"
                    stroke="#fff"
                    strokeWidth="3"
                />
                <path d="M8 24q12-9 24 0l-2 9H10z" fill="#d9f2e3" />
                <path d="M10 53h20l2 7q-12 5-24 0z" fill="#d9f2e3" />
                <rect
                    x="11"
                    y="35"
                    width="18"
                    height="16"
                    rx="4"
                    fill="#166534"
                />
                <circle cx="10" cy="9" r="2.5" fill="#fef08a" />
                <circle cx="30" cy="9" r="2.5" fill="#fef08a" />
            </svg>
        );
    }

    return (
        <span className="relative flex size-12 items-center justify-center rounded-full border-3 border-white bg-blue-600 text-white shadow-raised">
            <Navigation2 aria-hidden="true" className="size-6 fill-current" />
            {mode === 'bicycle' ? (
                <Bike
                    aria-hidden="true"
                    className="absolute -bottom-3 size-5 rounded-full bg-blue-600 p-0.5"
                />
            ) : null}
        </span>
    );
}

/** Turn-by-turn guidance over the whole map. Mounted from "Start" until "End". */
export function NavigationView({
    route: initial,
    mode,
    points,
    onEnd,
}: NavigationViewProps) {
    const map = useGlMap();
    const t = useT();
    const { locale } = useLocale();
    const text = useRouteText();
    const navigation = useNavigation({
        initial,
        mode,
        targets: points.slice(1),
    });
    const { route, at, spot, fix, progress, heading, status, others } =
        navigation;
    const [following, setFollowing] = useState(true);
    const [headingUp, setHeadingUp] = useState(true);
    const [muted, setMuted] = useState(false);
    const voice = useVoice(locale);
    const endButton = useRef<HTMLButtonElement>(null);
    const spoken = useRef(new Set<string>());
    const arrived = status === 'arrived';

    useWakeLock(!arrived);

    const nextStep = progress.next === null ? null : route.steps[progress.next];
    const isLast = progress.next === route.steps.length - 1;
    // The road to turn into; the step after it, when it follows at once.
    const thenStep =
        nextStep && progress.next !== null && nextStep.distance < 120
            ? (route.steps
                  .slice(progress.next + 1)
                  .find((step) => step.turn !== 'depart') ?? null)
            : null;
    const position = spot ?? fix;

    const say = useEffectEvent((key: string, sentence: () => string) => {
        if (muted || voice.locale === null || spoken.current.has(key)) {
            return;
        }

        spoken.current.add(key);
        voice.speak(sentence());
    });

    const announce = useEffectEvent(() => {
        if (status !== 'moving' || nextStep === null || voice.locale === null) {
            return;
        }

        const due = announcement(progress.toNext, mode);
        const speech = routeText(voice.locale);
        const { locale: spokenLocale } = voice;

        if (due === null) {
            return;
        }

        const start = route.geometry[nextStep.index].join();

        // Once the near one is said, the far one is old news.
        if (due === 'far' && spoken.current.has(`${start}:near`)) {
            return;
        }

        say(`${start}:${due}`, () => {
            const turn = speech.turn(nextStep, isLast);
            // An English voice cannot read a Bangla road name.
            const road =
                spokenLocale === 'bn' || /^[\x20-\x7e]+$/.test(nextStep.name)
                    ? nextStep.name
                    : '';
            const sentence =
                due === 'near'
                    ? turn
                    : translate(spokenLocale, 'map.nav.in', {
                          distance: speech.distance(progress.toNext),
                          turn,
                      });

            return road === '' || nextStep.turn === 'arrive'
                ? sentence
                : `${sentence}, ${road}`;
        });
    });

    useEffect(() => announce(), [progress.toNext, status, voice.locale]);

    const announceArrival = useEffectEvent(() => {
        const { locale: spokenLocale } = voice;

        if (arrived && spokenLocale !== null) {
            say('arrived', () => translate(spokenLocale, 'map.nav.arrived'));
        }
    });

    useEffect(() => announceArrival(), [arrived]);

    const lat = position?.lat ?? route.geometry[0][1];
    const lng = position?.lng ?? route.geometry[0][0];

    const aim = useEffectEvent((duration: number) => {
        if (!following) {
            return;
        }

        const { clientHeight } = map.getContainer();

        map.easeTo({
            center: [lng, lat],
            bearing: headingUp ? heading : 0,
            pitch: headingUp ? TILT : 0,
            zoom: ZOOM[mode],
            // More road ahead than behind.
            offset: [0, headingUp ? clientHeight * 0.18 : 0],
            duration,
            easing: (part) => part,
            animate: !prefersReducedMotion(),
        });
    });

    useEffect(() => aim(900), [lat, lng, heading]);
    useEffect(() => aim(400), [following, headingUp]);

    useEffect(() => {
        const before = { pitch: map.getPitch(), bearing: map.getBearing() };
        const onStart = (event: MapLibreEvent) => {
            if (event.originalEvent) {
                setFollowing(false);
            }
        };

        endButton.current?.focus();
        map.on('dragstart', onStart);
        map.on('zoomstart', onStart);
        map.on('rotatestart', onStart);
        map.on('pitchstart', onStart);

        return () => {
            map.off('dragstart', onStart);
            map.off('zoomstart', onStart);
            map.off('rotatestart', onStart);
            map.off('pitchstart', onStart);

            // Not when the whole map is being removed.
            if (map.style) {
                map.stop();
                map.jumpTo(before);
            }
        };
    }, [map]);

    const [done, left] = spot
        ? splitLine(route.geometry, at, spot)
        : [null, route.geometry];
    const speed =
        fix?.speed != null && Number.isFinite(fix.speed)
            ? Math.round(fix.speed * 3.6)
            : null;
    const notice =
        status === 'rerouting'
            ? t('map.nav.rerouting')
            : status === 'off'
              ? t('map.nav.offRoute')
              : status === 'denied'
                ? t('discovery.geo.denied')
                : navigation.weak
                  ? t('map.nav.weak')
                  : null;

    return (
        <>
            <RouteLines
                walking={mode === 'walk'}
                links={[]}
                lines={[
                    ...(others ?? []).map(({ geometry }) => ({
                        index: 0,
                        chosen: false,
                        geometry,
                    })),
                    ...(done
                        ? [{ index: null, chosen: false, geometry: done }]
                        : []),
                    { index: 0, chosen: true, geometry: left },
                ]}
            />
            <RoutePins points={[null, ...points.slice(1)]} />
            {position ? (
                <GlMarker
                    lat={position.lat}
                    lng={position.lng}
                    zIndex={6}
                    rotation={heading}
                >
                    <span role="img" aria-label={t('map.nav.you')}>
                        <Vehicle mode={mode} />
                    </span>
                </GlMarker>
            ) : null}

            <section
                aria-label={t('map.nav.title')}
                className="pointer-events-none absolute inset-0 z-20 flex flex-col justify-between p-3"
            >
                <div className="mx-auto w-full max-w-xl space-y-2">
                    <div className="pointer-events-auto overflow-hidden rounded-card bg-brand-700 text-white shadow-raised">
                        <div className="flex items-center gap-4 px-4 py-3">
                            {arrived || !nextStep ? (
                                <>
                                    <Flag
                                        aria-hidden="true"
                                        className="size-10 shrink-0"
                                    />
                                    <p
                                        role="status"
                                        className="text-2xl leading-9 font-bold"
                                    >
                                        {t('map.nav.arrived')}
                                    </p>
                                </>
                            ) : (
                                <>
                                    <TurnIcon
                                        turn={nextStep.turn}
                                        className="size-11 shrink-0"
                                    />
                                    <div className="min-w-0">
                                        {status === 'waiting' ? (
                                            <p className="text-lg font-semibold">
                                                {t('map.nav.waiting')}
                                            </p>
                                        ) : (
                                            <>
                                                <p className="text-2xl leading-9 font-bold tabular-nums">
                                                    {text.distance(
                                                        progress.toNext,
                                                    )}
                                                </p>
                                                {/* Read out per turn, not per metre. */}
                                                <p
                                                    role="status"
                                                    className="text-lg leading-7 font-semibold break-words"
                                                >
                                                    {text.turn(
                                                        nextStep,
                                                        isLast,
                                                    )}
                                                    {nextStep.name &&
                                                    nextStep.turn !== 'arrive'
                                                        ? ` · ${nextStep.name}`
                                                        : ''}
                                                </p>
                                            </>
                                        )}
                                    </div>
                                </>
                            )}
                        </div>
                        {thenStep && status === 'moving' ? (
                            <p className="flex items-center gap-2 bg-brand-800 px-4 py-1.5 text-sm font-semibold">
                                {t('map.nav.then')}
                                <TurnIcon
                                    turn={thenStep.turn}
                                    className="size-5"
                                />
                            </p>
                        ) : null}
                    </div>
                    {notice ? (
                        <p
                            role="status"
                            className="mx-auto flex w-fit items-center gap-2 rounded-pill bg-warning-bg px-4 py-1.5 text-base font-semibold text-warning-fg shadow-card"
                        >
                            <TriangleAlert
                                aria-hidden="true"
                                className="size-5"
                            />
                            {notice}
                        </p>
                    ) : null}
                </div>

                <div className="space-y-3">
                    <div className="flex items-end justify-between gap-3">
                        <div className="flex items-center gap-2">
                            {speed !== null && !arrived ? (
                                <p className="flex size-16 flex-col items-center justify-center rounded-full border border-line bg-surface leading-5 text-ink shadow-raised">
                                    <span className="text-xl font-bold tabular-nums">
                                        {formatNumber(speed, locale)}
                                    </span>
                                    <span className="text-[0.625rem] leading-3">
                                        {t('map.unit.kmh')}
                                    </span>
                                </p>
                            ) : null}
                            {following || arrived ? null : (
                                <Button
                                    className="pointer-events-auto shadow-raised"
                                    leadingIcon={
                                        <LocateFixed
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    }
                                    onClick={() => setFollowing(true)}
                                >
                                    {t('map.nav.recenter')}
                                </Button>
                            )}
                        </div>
                        {arrived ? null : (
                            <div className="flex flex-col gap-2">
                                <RoundButton
                                    label={t(
                                        headingUp
                                            ? 'map.nav.northUp'
                                            : 'map.nav.headingUp',
                                    )}
                                    onClick={() => {
                                        setHeadingUp(!headingUp);
                                        setFollowing(true);
                                    }}
                                >
                                    <Compass
                                        aria-hidden="true"
                                        className={cn(
                                            'size-6',
                                            headingUp && 'text-brand-700',
                                        )}
                                    />
                                </RoundButton>
                                {voice.locale ? (
                                    <RoundButton
                                        label={t(
                                            muted
                                                ? 'map.nav.unmute'
                                                : 'map.nav.mute',
                                        )}
                                        onClick={() => {
                                            voice.stop();
                                            setMuted(!muted);
                                        }}
                                    >
                                        {muted ? (
                                            <VolumeX
                                                aria-hidden="true"
                                                className="size-6"
                                            />
                                        ) : (
                                            <Volume2
                                                aria-hidden="true"
                                                className="size-6"
                                            />
                                        )}
                                    </RoundButton>
                                ) : null}
                                {/* The router knows no alternatives for a trip with stops. */}
                                {points.length === 2 && fix ? (
                                    <RoundButton
                                        label={t('map.nav.routes')}
                                        pressed={others !== null}
                                        onClick={() =>
                                            others === null
                                                ? void navigation.findOthers()
                                                : navigation.closeOthers()
                                        }
                                    >
                                        <Route
                                            aria-hidden="true"
                                            className="size-6"
                                        />
                                    </RoundButton>
                                ) : null}
                            </div>
                        )}
                    </div>

                    <div className="pointer-events-auto mx-auto w-full max-w-xl rounded-card bg-surface px-4 py-3 shadow-raised">
                        {others !== null ? (
                            <div className="mb-3 flex flex-wrap gap-2 border-b border-line pb-3">
                                {others.length === 0 ? (
                                    <p
                                        role="status"
                                        className="text-base text-ink-muted"
                                    >
                                        {t('map.nav.noRoutes')}
                                    </p>
                                ) : (
                                    others.map((other, index) => (
                                        <Button
                                            key={index}
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                navigation.follow(other)
                                            }
                                        >
                                            {text.duration(other.duration)} ·{' '}
                                            {text.distance(other.distance)}
                                        </Button>
                                    ))
                                )}
                            </div>
                        ) : null}
                        <div className="flex items-center justify-between gap-3">
                            {arrived ? (
                                <p className="min-w-0 text-base font-semibold break-words text-ink">
                                    {points[points.length - 1].name ??
                                        t('map.turn.arrive')}
                                </p>
                            ) : (
                                <div className="min-w-0">
                                    <p className="text-xl leading-8 font-bold text-brand-700">
                                        {text.duration(progress.duration)}
                                    </p>
                                    <p className="text-base leading-6 text-ink-muted">
                                        {text.distance(progress.distance)} ·{' '}
                                        {t('map.nav.arrival', {
                                            time: text.clock(progress.duration),
                                        })}
                                    </p>
                                </div>
                            )}
                            <Button
                                ref={endButton}
                                variant={arrived ? 'primary' : 'danger'}
                                leadingIcon={
                                    arrived ? undefined : (
                                        <X
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    )
                                }
                                onClick={onEnd}
                            >
                                {t(arrived ? 'map.nav.done' : 'map.nav.end')}
                            </Button>
                        </div>
                    </div>
                </div>
            </section>
        </>
    );
}
