import type { PointerEvent } from 'react';
import { prefersReducedMotion, tiltAt } from '@/lib/motion';

/** Handlers that lean `[data-tilt]` inside the element a little towards the mouse. */
export function useTilt() {
    const lean = (root: HTMLElement, x: number, y: number) => {
        const stage = root.querySelector<HTMLElement>('[data-tilt]');
        stage?.style.setProperty('--tilt-x', `${x}deg`);
        stage?.style.setProperty('--tilt-y', `${y}deg`);
    };

    return {
        onPointerMove: (event: PointerEvent<HTMLElement>) => {
            if (event.pointerType !== 'mouse' || prefersReducedMotion()) {
                return;
            }

            const box = event.currentTarget.getBoundingClientRect();
            lean(
                event.currentTarget,
                -tiltAt((event.clientY - box.top) / box.height, 6),
                tiltAt((event.clientX - box.left) / box.width, 12),
            );
        },
        onPointerLeave: (event: PointerEvent<HTMLElement>) =>
            lean(event.currentTarget, 0, 0),
    };
}
