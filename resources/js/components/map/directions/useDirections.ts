import { useEffect, useEffectEvent, useRef, useState } from 'react';
import type { LocatedPosition } from '@/components/discovery/useGeolocation';
import type { LatLng } from '@/types/discovery';
import type {
    DirectionsTarget,
    MapRoute,
    RoutePoint,
    TravelMode,
} from '@/types/map';
import { bestMode, pointsParam, useRoutes } from './useRoutes';
import type { ModeChoice, ModeResults } from './useRoutes';

export const MAX_STOPS = 3;

type Slot = RoutePoint | null;

export type Directions = {
    open: boolean;
    /** Start, stops, destination; null where nothing is chosen yet. */
    points: Slot[];
    choice: ModeChoice;
    /** The way of travelling on screen; null while "Best" is being worked out. */
    mode: TravelMode | null;
    results: ModeResults | null;
    routes: MapRoute[];
    /** Which of `routes` is chosen. */
    chosen: number;
    /** Which point the next click on the map sets. */
    picking: number | null;
    openTo: (target: RoutePoint | null, mode?: TravelMode | null) => void;
    close: () => void;
    setPoint: (index: number, point: Slot) => void;
    pickOnMap: (index: number | null) => void;
    pick: (position: LatLng) => void;
    addStop: () => void;
    removeStop: (index: number) => void;
    swap: () => void;
    setChoice: (choice: ModeChoice) => void;
    choose: (index: number) => void;
    fromMyLocation: (index: number) => Promise<void>;
    retry: () => void;
};

export type UseDirectionsOptions = {
    initial: DirectionsTarget | null;
    /** The last known GPS position. */
    position: LatLng | null;
    /** Ask for the GPS position; null when it cannot be had (or is switched off). */
    locate: () => Promise<LocatedPosition | null>;
};

export function gpsPoint({ lat, lng }: LatLng): RoutePoint {
    return { name: null, lat, lng, kind: 'gps', propertyId: null };
}

/** State of the directions panel: the points, the way of travelling and the chosen route. */
export function useDirections({
    initial,
    position,
    locate,
}: UseDirectionsOptions): Directions {
    const [open, setOpen] = useState(initial !== null);
    const [points, setPoints] = useState<Slot[]>(() => [
        null,
        initial ? { ...initial, kind: 'place' } : null,
    ]);
    const [choice, setChoice] = useState<ModeChoice>(initial?.mode ?? 'best');
    const [chosen, setChosen] = useState<{ key: string; index: number }>({
        key: '',
        index: 0,
    });
    const [picking, setPicking] = useState<number | null>(initial ? 0 : null);
    const [attempt, setAttempt] = useState(0);
    // A slow GPS answer must not overwrite what the visitor chose in the meantime.
    const version = useRef(0);

    const complete = points.filter((point) => point !== null);
    const param =
        open && complete.length === points.length
            ? pointsParam(complete)
            : null;
    const results = useRoutes(param, choice, attempt);
    const mode =
        choice !== 'best' ? choice : results ? bestMode(results) : null;
    const routes = (mode && results?.[mode].routes) || [];
    const chosenKey = `${param}#${mode}`;

    const update = (next: Slot[]) => {
        version.current += 1;
        setPoints(next);

        // Typing is hard on a phone: the first empty point can always be tapped instead.
        const empty = next.findIndex((point) => point === null);

        setPicking(empty === -1 ? null : empty);
    };

    const locateInto = async (index: number, from: Slot[]) => {
        const asked = version.current;
        const found = await locate();

        if (found && version.current === asked) {
            update(
                from.map((point, at) =>
                    at === index ? gpsPoint(found) : point,
                ),
            );
        }
    };

    // A directions link: use the position at once when that was allowed before. The browser's
    // question only ever follows a press on a button.
    const startHere = useEffectEvent(() => {
        if (initial) {
            void locateInto(0, points);
        }
    });

    useEffect(() => {
        let current = true;

        void navigator.permissions
            ?.query({ name: 'geolocation' })
            .then(({ state }) => {
                if (current && state === 'granted') {
                    startHere();
                }
            })
            .catch(() => undefined);

        return () => {
            current = false;
        };
    }, []);

    return {
        open,
        points,
        choice,
        mode,
        results,
        routes,
        chosen:
            chosen.key === chosenKey && chosen.index < routes.length
                ? chosen.index
                : 0,
        picking,
        openTo: (target, wanted) => {
            const next = [position ? gpsPoint(position) : null, target];

            setOpen(true);
            setChoice(wanted ?? 'best');
            update(next);

            if (!position) {
                void locateInto(0, next);
            }
        },
        close: () => {
            version.current += 1;
            setOpen(false);
            setPicking(null);
        },
        setPoint: (index, point) =>
            update(points.map((old, at) => (at === index ? point : old))),
        pickOnMap: setPicking,
        pick: ({ lat, lng }) => {
            if (picking !== null) {
                update(
                    points.map((old, at) =>
                        at === picking
                            ? {
                                  name: null,
                                  lat,
                                  lng,
                                  kind: 'place',
                                  propertyId: null,
                              }
                            : old,
                    ),
                );
            }
        },
        addStop: () => {
            if (points.length < MAX_STOPS + 2) {
                update([...points.slice(0, -1), null, ...points.slice(-1)]);
            }
        },
        removeStop: (index) => update(points.filter((_, at) => at !== index)),
        swap: () => update([...points].reverse()),
        setChoice,
        choose: (index) => setChosen({ key: chosenKey, index }),
        fromMyLocation: (index) => locateInto(index, points),
        retry: () => setAttempt((value) => value + 1),
    };
}
