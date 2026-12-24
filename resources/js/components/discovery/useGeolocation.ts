import { useCallback, useState } from 'react';
import type { LatLng } from '@/types/discovery';

export type GeolocationStatus =
    | 'idle'
    | 'locating'
    | 'denied'
    | 'unavailable'
    | 'timeout'
    | 'unsupported';

const FAILURES: readonly GeolocationStatus[] = [
    'denied',
    'unavailable',
    'timeout',
    'unsupported',
];

export function isGeolocationFailure(status: GeolocationStatus): boolean {
    return FAILURES.includes(status);
}

/** A GPS position with its error margin in metres. */
export type LocatedPosition = LatLng & { accuracy: number };

export type UseGeolocation = {
    status: GeolocationStatus;
    /** Ask the browser for the position; resolves to null on any failure. */
    locate: () => Promise<LocatedPosition | null>;
    reset: () => void;
};

/**
 * Browser geolocation with a typed failure reason, so the UI can offer the
 * manual-location fallback and say WHY (permission denied, no signal, ...).
 * The permission prompt only appears when `locate()` is called from a click.
 */
export function useGeolocation(): UseGeolocation {
    const [status, setStatus] = useState<GeolocationStatus>('idle');

    const locate = useCallback((): Promise<LocatedPosition | null> => {
        if (typeof navigator === 'undefined' || !navigator.geolocation) {
            setStatus('unsupported');

            return Promise.resolve(null);
        }

        setStatus('locating');

        return new Promise((resolve) => {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    setStatus('idle');
                    resolve({
                        lat: position.coords.latitude,
                        lng: position.coords.longitude,
                        accuracy: position.coords.accuracy,
                    });
                },
                (error) => {
                    setStatus(
                        error.code === error.PERMISSION_DENIED
                            ? 'denied'
                            : error.code === error.TIMEOUT
                              ? 'timeout'
                              : 'unavailable',
                    );
                    resolve(null);
                },
                {
                    enableHighAccuracy: false,
                    timeout: 10000,
                    maximumAge: 60000,
                },
            );
        });
    }, []);

    const reset = useCallback(() => setStatus('idle'), []);

    return { status, locate, reset };
}
