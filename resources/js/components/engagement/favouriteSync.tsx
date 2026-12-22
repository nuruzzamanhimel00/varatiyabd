import {
    createContext,
    useCallback,
    useContext,
    useMemo,
    useState,
} from 'react';
import type { ReactNode } from 'react';

type FavouriteSync = {
    states: Record<number, boolean>;
    set: (propertyId: number, favourited: boolean) => void;
};

const FavouriteSyncContext = createContext<FavouriteSync | null>(null);

/**
 * Keeps every heart for the same listing in step on one page (e.g. the map's
 * result list and the marker popup). Wrap the page content once; hearts
 * outside a provider still work on their own.
 */
export function FavouriteSyncProvider({ children }: { children: ReactNode }) {
    const [states, setStates] = useState<Record<number, boolean>>({});

    const set = useCallback((propertyId: number, favourited: boolean) => {
        setStates((current) => ({ ...current, [propertyId]: favourited }));
    }, []);

    const value = useMemo(() => ({ states, set }), [states, set]);

    return (
        <FavouriteSyncContext.Provider value={value}>
            {children}
        </FavouriteSyncContext.Provider>
    );
}

/** The synced state of a listing (falling back to the server's) and its setter. */
export function useSyncedFavourite(
    propertyId: number,
    serverValue: boolean,
): [boolean, (favourited: boolean) => void] {
    const sync = useContext(FavouriteSyncContext);

    return [
        sync?.states[propertyId] ?? serverValue,
        (favourited) => sync?.set(propertyId, favourited),
    ];
}
