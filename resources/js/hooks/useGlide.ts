import { useEffect, useRef, useState } from 'react';
import { countAt, prefersReducedMotion } from '@/lib/motion';

/** Follows `target` in quick steps, starting from the number shown now. */
export function useGlide(target: number, duration = 400): number {
    const [value, setValue] = useState(target);
    const shown = useRef(target);

    useEffect(() => {
        const from = shown.current;

        if (from === target) {
            return;
        }

        const start = performance.now();
        const still = prefersReducedMotion();
        let frame = requestAnimationFrame(function step(now) {
            const elapsed = still ? duration : now - start;
            const way = countAt(Math.abs(target - from), elapsed, duration);
            shown.current = target > from ? from + way : from - way;
            setValue(shown.current);

            if (elapsed < duration) {
                frame = requestAnimationFrame(step);
            }
        });

        return () => cancelAnimationFrame(frame);
    }, [target, duration]);

    return value;
}
