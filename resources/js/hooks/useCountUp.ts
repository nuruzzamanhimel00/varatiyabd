import { useEffect, useState } from 'react';
import { countAt, prefersReducedMotion } from '@/lib/motion';

/** Runs from 0 to `target` once `active`; with reduced motion it is there at once. */
export function useCountUp(
    target: number,
    active: boolean,
    delay = 0,
    duration = 1200,
): number {
    const [value, setValue] = useState(0);

    useEffect(() => {
        if (!active) {
            return;
        }

        const start = performance.now() + delay;
        const still = prefersReducedMotion();
        let frame = requestAnimationFrame(function step(now) {
            const next = still
                ? target
                : countAt(target, now - start, duration);
            setValue(next);

            if (!still && now - start < duration) {
                frame = requestAnimationFrame(step);
            }
        });

        return () => cancelAnimationFrame(frame);
    }, [target, active, delay, duration]);

    return value;
}
