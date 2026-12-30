import { router } from '@inertiajs/react';
import { useSyncExternalStore } from 'react';
import {
    parseProgress,
    parseRecord,
    placeOf,
    serializeRecord,
    stopAfter,
    stopNear,
    STOPS,
    TOUR_PROGRESS_KEY,
    TOUR_STORAGE_KEY,
} from '@/lib/tour';
import type { TourPage, TourRecord, TourStatus, TourStop } from '@/lib/tour';
import { localizedHref } from '@/lib/locale';
import { publicNav } from '@/lib/nav';
import type { Locale } from '@/types/shared';

/**
 * The guided tour of this browser tab, shared by every component. A module-level store (like
 * `useConsent`), so it survives page changes. On the server and while hydrating nothing is
 * known yet and nothing of the tour is rendered.
 */
export type TourState = {
    hydrated: boolean;
    record: TourRecord | null;
    /** `paused` = left for now; a small button offers to go on. */
    stage: 'idle' | 'welcome' | 'running' | 'paused' | 'finish';
    stop: string;
    /** Which way the visitor is walking, to pass a missing stop in the same direction. */
    step: 1 | -1;
    /** Stops whose part is not on this site (section hidden, nothing listed). */
    missing: string[];
    /** Just skipped: say where the tour can be found again. */
    farewell: boolean;
};

const SERVER_STATE: TourState = {
    hydrated: false,
    record: null,
    stage: 'idle',
    stop: STOPS[0].id,
    step: 1,
    missing: [],
    farewell: false,
};

const PATHS: Partial<Record<TourPage, string>> = {
    home: publicNav.home,
    properties: publicNav.properties,
    map: publicNav.mapSearch,
};

let state: TourState | null = null;
let opener: HTMLElement | null = null;
const listeners = new Set<() => void>();

/** Storage can be switched off or full; the tour then simply forgets. */
function stored(kind: 'localStorage' | 'sessionStorage', key: string) {
    try {
        return window[kind].getItem(key);
    } catch {
        return null;
    }
}

function store(
    kind: 'localStorage' | 'sessionStorage',
    key: string,
    value: string | null,
): void {
    try {
        if (value === null) {
            window[kind].removeItem(key);
        } else {
            window[kind].setItem(key, value);
        }
    } catch {
        // See above.
    }
}

function read(): TourState {
    state ??= {
        ...SERVER_STATE,
        hydrated: true,
        record: parseRecord(stored('localStorage', TOUR_STORAGE_KEY)),
        ...parseProgress(stored('sessionStorage', TOUR_PROGRESS_KEY)),
    };

    return state;
}

function update(patch: Partial<TourState>): void {
    state = { ...read(), ...patch };

    const { stage, stop, missing } = state;
    store(
        'sessionStorage',
        TOUR_PROGRESS_KEY,
        stage === 'running' || stage === 'paused'
            ? JSON.stringify({ stage, stop, missing })
            : null,
    );
    listeners.forEach((listener) => listener());
}

function remember(status: TourStatus): TourRecord | null {
    const value = serializeRecord(status, new Date());
    store('localStorage', TOUR_STORAGE_KEY, value);

    return parseRecord(value);
}

function restoreFocus(): void {
    const target = opener;
    opener = null;

    if (target?.isConnected) {
        target.focus({ preventScroll: true });
    }
}

const present = (): TourStop[] =>
    STOPS.filter((stop) => !read().missing.includes(stop.id));

function currentLocale(): Locale {
    return document.documentElement.lang === 'en' ? 'en' : 'bn';
}

/** Show a stop, opening its page first when the visitor is elsewhere. */
function visit(stop: TourStop, step: 1 | -1): void {
    update({ stage: 'running', stop: stop.id, step });

    const path = stop.page && PATHS[stop.page];

    if (path && placeOf(window.location.pathname) !== stop.page) {
        router.visit(localizedHref(path, currentLocale()));
    }
}

function walk(step: 1 | -1): void {
    const stop = stopAfter(present(), read().stop, step);

    if (stop) {
        visit(stop, step);
    } else {
        update({ stage: step === 1 ? 'finish' : 'welcome' });
    }
}

export const tour = {
    /** Open the welcome screen; pass the pressed control so focus returns to it afterwards. */
    open: (trigger?: HTMLElement | null): void => {
        opener = trigger ?? null;
        update({ stage: 'welcome', missing: [], farewell: false });
    },
    begin: (): void => {
        visit(present()[0], 1);
    },
    next: () => walk(1),
    previous: () => walk(-1),
    /** The part of the current stop is not there: leave the stop out from now on. */
    miss: (): void => {
        const { stop, step, missing } = read();
        const following = stopAfter(present(), stop, step);

        update({ missing: [...missing, stop] });

        if (following) {
            visit(following, step);
        } else {
            update({ stage: step === 1 ? 'finish' : 'welcome' });
        }
    },
    /** Close for now. It is not offered by itself again, only the small button stays. */
    pause: (): void => {
        update({
            stage: 'paused',
            record: read().record ?? remember('skipped'),
        });
        restoreFocus();
    },
    resume: (): void => {
        const { stop } = read();
        visit(present().find(({ id }) => id === stop) ?? present()[0], 1);
    },
    skip: (): void => {
        const { record } = read();

        update({
            stage: 'idle',
            // Skipping a repeat does not undo a finished tour.
            record:
                record?.status === 'completed' ? record : remember('skipped'),
            farewell: true,
        });
        restoreFocus();
    },
    complete: (): void => {
        update({ record: remember('completed') });
    },
    close: (): void => {
        update({ stage: 'idle' });
        restoreFocus();
    },
    dismissFarewell: (): void => {
        update({ farewell: false });
    },
    /**
     * The visitor arrived on a page. If it is not the one of the current stop they went there
     * by themselves (a link, back or forward): go along when the tour has a stop there,
     * otherwise wait.
     */
    arrive: (url: string): void => {
        const { stage, stop } = read();

        if (stage !== 'running') {
            return;
        }

        const place = placeOf(url);
        const current = STOPS.find(({ id }) => id === stop);

        if (!current?.page || current.page === place) {
            return;
        }

        const near = stopNear(present(), stop, place);
        update(near ? { stop: near.id, step: 1 } : { stage: 'paused' });
    },
};

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => {
        listeners.delete(listener);
    };
}

export function useTour(): TourState & { stops: TourStop[] } {
    const snapshot = useSyncExternalStore(subscribe, read, () => SERVER_STATE);

    return {
        ...snapshot,
        stops: STOPS.filter((stop) => !snapshot.missing.includes(stop.id)),
    };
}
