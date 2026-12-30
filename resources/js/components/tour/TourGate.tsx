import { router, usePage } from '@inertiajs/react';
import { Footprints, X } from 'lucide-react';
import { lazy, Suspense, useEffect } from 'react';
import { Button } from '@/components/ui/Button';
import { Toast } from '@/components/ui/Toast';
import { useAuth } from '@/hooks/useAuth';
import { useConsent } from '@/hooks/useConsent';
import { useT } from '@/hooks/useT';
import { tour, useTour } from '@/hooks/useTour';
import { placeOf } from '@/lib/tour';

const TourExperience = lazy(() => import('./TourExperience'));

/** Time (ms) for the page to appear before the welcome covers it. */
const SETTLE = 900;

/**
 * Decides when the tour shows itself. A guest who is here for the first time gets the welcome
 * screen on the home page and a small invitation on other pages; a member only the invitation,
 * an admin nothing. The cookie question goes first. Mount once in the public layout.
 */
export function TourGate() {
    const t = useT();
    const { url } = usePage();
    const { isGuest, hasRole } = useAuth();
    const { bannerVisible } = useConsent();
    const { hydrated, record, stage, farewell } = useTour();

    const place = placeOf(url);
    const offer =
        hydrated &&
        record === null &&
        stage === 'idle' &&
        !bannerVisible &&
        !hasRole('admin');
    const welcome = offer && isGuest && place === 'home';

    useEffect(() => {
        tour.arrive(window.location.pathname);

        return router.on('navigate', (event) =>
            tour.arrive(event.detail.page.url),
        );
    }, []);

    useEffect(() => {
        if (!welcome) {
            return;
        }

        const timer = window.setTimeout(() => tour.open(), SETTLE);

        return () => window.clearTimeout(timer);
    }, [welcome]);

    if (stage === 'welcome' || stage === 'running' || stage === 'finish') {
        return (
            <Suspense fallback={null}>
                <TourExperience />
            </Suspense>
        );
    }

    if (farewell) {
        return (
            <div className="pb-safe pointer-events-none fixed inset-x-4 bottom-4 z-50 sm:left-auto sm:w-96">
                <Toast onDismiss={tour.dismissFarewell}>
                    {t('tour.farewell')}
                </Toast>
            </div>
        );
    }

    const paused = stage === 'paused';

    // The map fills its page, a button over it would be in the way.
    if ((!offer && !paused) || welcome || (place === 'map' && !paused)) {
        return null;
    }

    return (
        <aside
            aria-label={t('tour.name')}
            className="pb-safe fixed bottom-4 left-4 z-40 flex max-w-[calc(100%-2rem)] animate-pop items-center rounded-pill bg-navy-900 pr-1 text-white shadow-overlay"
        >
            <Button
                variant="ghost"
                onClick={(event) =>
                    paused ? tour.resume() : tour.open(event.currentTarget)
                }
                leadingIcon={
                    <Footprints
                        aria-hidden="true"
                        className="size-5 text-paint-glow"
                    />
                }
                className="pr-2 text-left text-white hover:bg-white/10 hover:text-white focus-visible:outline-white active:bg-white/20"
            >
                {t(paused ? 'tour.resume' : 'tour.invite')}
            </Button>
            <button
                type="button"
                onClick={tour.skip}
                aria-label={t('tour.inviteClose')}
                className="inline-flex size-11 shrink-0 items-center justify-center rounded-full text-slate-300 hover:bg-white/10 hover:text-white focus-visible:outline-white"
            >
                <X aria-hidden="true" className="size-5" />
            </button>
        </aside>
    );
}
