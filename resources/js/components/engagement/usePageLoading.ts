import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/** True while Inertia is navigating, so lists can show a skeleton and `aria-busy`. */
export function usePageLoading(): boolean {
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const stopStart = router.on('start', () => setLoading(true));
        const stopFinish = router.on('finish', () => setLoading(false));

        return () => {
            stopStart();
            stopFinish();
        };
    }, []);

    return loading;
}
