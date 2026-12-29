import { useCallback, useEffect, useState } from 'react';

/**
 * Turns true once, when the element comes into view, and stays true.
 * `threshold` is the part of the element that must be visible.
 */
export function useInView<T extends Element>(
    threshold = 0.3,
): [(node: T | null) => void, boolean] {
    const [node, setNode] = useState<T | null>(null);
    const [seen, setSeen] = useState(false);

    useEffect(() => {
        if (!node || seen) {
            return;
        }

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) {
                    setSeen(true);
                }
            },
            { threshold },
        );

        observer.observe(node);

        return () => observer.disconnect();
    }, [node, seen, threshold]);

    return [useCallback((element: T | null) => setNode(element), []), seen];
}
