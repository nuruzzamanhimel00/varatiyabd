import { usePage } from '@inertiajs/react';
import { MapPinned } from 'lucide-react';
import { Suspense, lazy, useEffect, useRef, useState } from 'react';
import { NearMeButton } from '@/components/discovery/NearMeButton';
import { fetchJson, mapFetchError } from '@/components/discovery/useMapFetch';
import type { MapFetchError } from '@/components/discovery/useMapFetch';
import { Button, ButtonLink, Skeleton } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { localizedHref } from '@/lib/locale';
import { publicNav } from '@/lib/nav';
import { markers as mapMarkers } from '@/routes/map-search';
import type { ButtonSectionData } from '@/types/home';
import type { MapMarkersResponse } from '@/types/map';

const MapPreview = lazy(() => import('./MapPreview'));

/** Ungrouped pins: more than this would be a slow, solid block of green. */
const PINS = 150;

type State =
    | { status: 'waiting' | 'loading' }
    | { status: 'ready'; data: MapMarkersResponse }
    | { status: 'error'; kind: MapFetchError };

/** Listings on a small live map (the map search's own data), with the way to the full map. */
export function MapSection({ section }: { section: ButtonSectionData }) {
    const t = useT();
    const { locale } = useLocale();
    const { settings } = usePage().props;
    const box = useRef<HTMLDivElement>(null);
    const [state, setState] = useState<State>({ status: 'waiting' });
    const [attempt, setAttempt] = useState(0);
    const waiting = state.status === 'waiting';

    useEffect(() => {
        if (!waiting || !box.current) {
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    setState({ status: 'loading' });
                }
            },
            { rootMargin: '300px' },
        );
        observer.observe(box.current);

        return () => observer.disconnect();
    }, [waiting]);

    useEffect(() => {
        if (waiting) {
            return;
        }

        const controller = new AbortController();

        fetchJson<MapMarkersResponse>(
            localizedHref(mapMarkers.url(), locale),
            controller.signal,
        )
            .then((data) => setState({ status: 'ready', data }))
            .catch((error: unknown) => {
                if (!controller.signal.aborted) {
                    setState({ status: 'error', kind: mapFetchError(error) });
                }
            });

        return () => controller.abort();
    }, [waiting, attempt, locale]);

    const total = state.status === 'ready' ? state.data.meta.total : 0;

    return (
        <section aria-labelledby="home-map" className="bg-brand-50">
            <div className="mx-auto grid max-w-page items-center gap-8 px-4 py-section sm:px-6 lg:grid-cols-[2fr_3fr] lg:gap-12 lg:px-8 lg:py-section-lg">
                <div>
                    <h2
                        id="home-map"
                        className="text-2xl font-bold text-ink md:text-3xl"
                    >
                        {section.title}
                    </h2>
                    <p className="mt-3 text-base text-ink-muted md:text-lg">
                        {section.subtitle}
                    </p>
                    {total > 0 ? (
                        <p className="mt-3 text-base font-semibold text-brand-800">
                            {t('home.map.total', {
                                plural: total,
                                count: formatNumber(total, locale),
                            })}
                        </p>
                    ) : null}
                    <div className="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        <ButtonLink
                            href={publicNav.mapSearch}
                            size="lg"
                            leadingIcon={
                                <MapPinned
                                    aria-hidden="true"
                                    className="size-5"
                                />
                            }
                        >
                            {section.button}
                        </ButtonLink>
                        {settings.map.gps_enabled ? <NearMeButton /> : null}
                    </div>
                </div>

                <div
                    ref={box}
                    className="h-80 overflow-hidden rounded-sheet border border-line bg-surface-sunken shadow-raised md:h-[28rem]"
                >
                    {state.status === 'error' ? (
                        <div
                            role="alert"
                            className="flex size-full flex-col items-center justify-center gap-4 p-6 text-center"
                        >
                            <p className="max-w-sm text-base text-ink">
                                {t(
                                    state.kind === 'rate'
                                        ? 'home.map.errorBusy'
                                        : 'home.map.error',
                                )}
                            </p>
                            <Button
                                variant="outline"
                                onClick={() => {
                                    setState({ status: 'loading' });
                                    setAttempt((value) => value + 1);
                                }}
                            >
                                {t('common.retry')}
                            </Button>
                        </div>
                    ) : state.status === 'ready' ? (
                        <Suspense
                            fallback={
                                <Skeleton className="size-full rounded-none" />
                            }
                        >
                            <MapPreview
                                points={state.data.data.slice(0, PINS)}
                                className="h-full rounded-none"
                            />
                        </Suspense>
                    ) : (
                        <Skeleton className="size-full rounded-none" />
                    )}
                </div>
            </div>
        </section>
    );
}
