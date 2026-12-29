/** Whether the visitor asked their device for less movement. */
export function prefersReducedMotion(): boolean {
    return (
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

/** Number to show after `elapsed` ms of a count-up: fast at first, slow at the end, exact when done. */
export function countAt(
    target: number,
    elapsed: number,
    duration: number,
): number {
    if (elapsed >= duration) {
        return target;
    }

    const left = 1 - Math.max(0, elapsed) / duration;

    return Math.round(target * (1 - left ** 4));
}

/** Degrees to lean towards the pointer, given its place (0 to 1) along a side. */
export function tiltAt(place: number, range: number): number {
    return (Math.min(1, Math.max(0, place)) - 0.5) * range;
}

/** Delay for the n-th item of a row; items after `max` start together with it. */
export function stagger(index: number, step: number, max = 8): string {
    return `${Math.min(index, max) * step}ms`;
}
