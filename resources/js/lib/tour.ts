/**
 * The guided tour without React or the DOM: its stops, where to go next, what is
 * remembered in the browser and where the card fits next to the lit-up part.
 */

export const TOUR_STORAGE_KEY = 'varatiyabd_onboarding_completed';
export const TOUR_PROGRESS_KEY = 'varatiyabd_onboarding_progress';

/** Raise it to offer a much changed tour to everyone once more. */
const VERSION = 1;

export type TourStatus = 'completed' | 'skipped';
export type TourRecord = { version: number; status: TourStatus; at: string };

export type TourPage = 'home' | 'properties' | 'map' | 'listing';
export type TourPlace = TourPage | 'other';

export type TourChapter = 'welcome' | 'home' | 'search' | 'finish';

export type TourStop = {
    id: string;
    chapter: TourChapter;
    /** The page it is on; left out, it is on every public page. */
    page?: TourPage;
    /** `data-tour` name of the part to light up. */
    target: string;
    /** The visitor may use the lit-up part. */
    touch?: boolean;
    /** How long (ms) the part may take to appear before the stop is left out. */
    patience?: number;
};

export const STOPS: TourStop[] = [
    { id: 'nav', chapter: 'home', page: 'home', target: 'nav' },
    {
        id: 'categories',
        chapter: 'home',
        page: 'home',
        target: 'categories',
        touch: true,
    },
    {
        id: 'areas',
        chapter: 'home',
        page: 'home',
        target: 'areas',
        touch: true,
    },
    {
        id: 'search',
        chapter: 'search',
        page: 'home',
        target: 'search',
        touch: true,
    },
    {
        id: 'filters',
        chapter: 'search',
        page: 'properties',
        target: 'filters',
        touch: true,
    },
    {
        id: 'results',
        chapter: 'search',
        page: 'properties',
        target: 'results',
        touch: true,
    },
];

/** Which page of the tour a path is, in either language. */
export function placeOf(url: string): TourPlace {
    const path =
        url
            .split(/[?#]/)[0]
            .replace(/^\/en(?=\/|$)/, '')
            .replace(/\/+$/, '') || '/';

    if (path === '/') {
        return 'home';
    }

    if (path === '/properties') {
        return 'properties';
    }

    if (path === '/map-search') {
        return 'map';
    }

    return /^\/properties\/[^/]+$/.test(path) ? 'listing' : 'other';
}

/** The stop `step` places further; null past either end. */
export function stopAfter(
    stops: TourStop[],
    id: string,
    step: 1 | -1,
): TourStop | null {
    const index = stops.findIndex((stop) => stop.id === id);

    return index === -1 ? null : (stops[index + step] ?? null);
}

/** The stop on `place` closest to the current one, for a visitor who went there by themselves. */
export function stopNear(
    stops: TourStop[],
    id: string,
    place: TourPlace,
): TourStop | null {
    const from = stops.findIndex((stop) => stop.id === id);
    let best: TourStop | null = null;
    let distance = Infinity;

    stops.forEach((stop, index) => {
        if (stop.page === place && Math.abs(index - from) < distance) {
            best = stop;
            distance = Math.abs(index - from);
        }
    });

    return best;
}

/** The chapters that still have something to show, from the welcome to the end. */
export function chaptersOf(stops: TourStop[]): TourChapter[] {
    return ['welcome', ...new Set(stops.map((stop) => stop.chapter)), 'finish'];
}

function parse(value: string | null): Record<string, unknown> | null {
    try {
        const data: unknown = JSON.parse(value ?? 'null');

        return typeof data === 'object' && data !== null
            ? (data as Record<string, unknown>)
            : null;
    } catch {
        return null;
    }
}

export function serializeRecord(status: TourStatus, now: Date): string {
    return JSON.stringify({ version: VERSION, status, at: now.toISOString() });
}

/** What was remembered; null when nothing, something unreadable or an older tour. */
export function parseRecord(value: string | null): TourRecord | null {
    const data = parse(value);

    if (
        data?.version !== VERSION ||
        (data.status !== 'completed' && data.status !== 'skipped')
    ) {
        return null;
    }

    return {
        version: VERSION,
        status: data.status,
        at: typeof data.at === 'string' ? data.at : '',
    };
}

export type TourProgress = {
    stage: 'running' | 'paused';
    stop: string;
    missing: string[];
};

/** Where this browser tab was in the tour; null when it was not on it. */
export function parseProgress(value: string | null): TourProgress | null {
    const data = parse(value);

    if (
        (data?.stage !== 'running' && data?.stage !== 'paused') ||
        !STOPS.some((stop) => stop.id === data.stop)
    ) {
        return null;
    }

    return {
        stage: data.stage,
        stop: data.stop as string,
        missing: Array.isArray(data.missing)
            ? data.missing.filter((id) => typeof id === 'string')
            : [],
    };
}

export type Box = { x: number; y: number; width: number; height: number };
export type Size = { width: number; height: number };

const GAP = 16;

const clamp = (value: number, low: number, high: number) =>
    Math.max(low, Math.min(value, high));

/** The part of a box inside the window, `pad` wider on every side. */
export function holeFor(target: Box, view: Size, pad = 8): Box {
    const x = clamp(target.x - pad, 4, view.width);
    const y = clamp(target.y - pad, 4, view.height);

    return {
        x,
        y,
        width: Math.max(
            0,
            Math.min(target.x + target.width + pad, view.width - 4) - x,
        ),
        height: Math.max(
            0,
            Math.min(target.y + target.height + pad, view.height - 4) - y,
        ),
    };
}

/**
 * Top left corner of the card: beside the hole where it fits without covering it (right, left,
 * below, above), otherwise in the lower right corner. On a narrow window always at the bottom.
 */
export function placeCard(
    hole: Box,
    card: Size,
    view: Size,
    narrow: boolean,
): { x: number; y: number } {
    const low = view.height - card.height - GAP;
    const right = view.width - card.width - GAP;

    if (narrow) {
        return { x: (view.width - card.width) / 2, y: low + GAP / 2 };
    }

    const level = clamp(
        hole.y + hole.height / 2 - card.height / 2,
        GAP,
        Math.max(GAP, low),
    );
    const along = clamp(
        hole.x + hole.width / 2 - card.width / 2,
        GAP,
        Math.max(GAP, right),
    );

    if (hole.x + hole.width + GAP <= right) {
        return { x: hole.x + hole.width + GAP, y: level };
    }

    if (hole.x - GAP - card.width >= GAP) {
        return { x: hole.x - GAP - card.width, y: level };
    }

    if (hole.y + hole.height + GAP <= low) {
        return { x: along, y: hole.y + hole.height + GAP };
    }

    if (hole.y - GAP - card.height >= GAP) {
        return { x: along, y: hole.y - GAP - card.height };
    }

    return { x: right, y: low };
}

/** Clip path of the whole window with a rounded hole in it. */
export function holePath(hole: Box, view: Size, radius = 14): string {
    const { x, y, width: w, height: h } = hole;
    const r = Math.min(radius, w / 2, h / 2);

    return `path(evenodd, "M0 0H${view.width}V${view.height}H0Z M${x + r} ${y}H${x + w - r}A${r} ${r} 0 0 1 ${x + w} ${y + r}V${y + h - r}A${r} ${r} 0 0 1 ${x + w - r} ${y + h}H${x + r}A${r} ${r} 0 0 1 ${x} ${y + h - r}V${y + r}A${r} ${r} 0 0 1 ${x + r} ${y}Z")`;
}
