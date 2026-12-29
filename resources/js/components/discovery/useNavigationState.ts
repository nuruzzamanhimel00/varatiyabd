import { router } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';

export type NavigationState = {
    /** A visit is in flight (filter change, pagination): show skeletons. */
    busy: boolean;
    /** The last visit failed (network or HTTP error). */
    failed: boolean;
    clearFailed: () => void;
};

/**
 * Tracks Inertia visits so list pages can show a skeleton while a filter or
 * page change loads and an error alert with "try again" when it fails.
 */
export function useNavigationState(): NavigationState {
    const [busy, setBusy] = useState(false);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        const offStart = router.on('start', (event) => {
            // Opening a card keeps the list as it is, so its photo can grow into the listing.
            setBusy(!event.detail.visit.viewTransition);
            setFailed(false);
        });
        const offFinish = router.on('finish', () => setBusy(false));
        const offNetwork = router.on('networkError', () => setFailed(true));
        const offHttp = router.on('httpException', () => setFailed(true));

        return () => {
            offStart();
            offFinish();
            offNetwork();
            offHttp();
        };
    }, []);

    const clearFailed = useCallback(() => setFailed(false), []);

    return { busy, failed, clearFailed };
}
