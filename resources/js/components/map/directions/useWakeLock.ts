import { useEffect } from 'react';

/** Keep the screen on while mounted, where the browser can. */
export function useWakeLock(active: boolean): void {
    useEffect(() => {
        if (!active || !('wakeLock' in navigator)) {
            return;
        }

        let ended = false;
        let lock: WakeLockSentinel | null = null;

        const request = async () => {
            if (document.visibilityState !== 'visible') {
                return;
            }

            try {
                lock = await navigator.wakeLock.request('screen');

                if (ended) {
                    void lock.release();
                }
            } catch {
                // Low battery or not allowed: navigation works without it.
            }
        };

        void request();
        // The browser drops the lock when the page is hidden.
        const onVisible = () => void request();

        document.addEventListener('visibilitychange', onVisible);

        return () => {
            ended = true;
            document.removeEventListener('visibilitychange', onVisible);
            void lock?.release();
        };
    }, [active]);
}
