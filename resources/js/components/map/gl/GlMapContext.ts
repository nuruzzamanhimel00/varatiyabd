import type { Map as MapLibreMap } from 'maplibre-gl';
import { createContext, useContext } from 'react';

export const GlMapContext = createContext<MapLibreMap | null>(null);

/** The MapLibre map this component is drawn on. */
export function useGlMap(): MapLibreMap {
    const map = useContext(GlMapContext);

    if (map === null) {
        throw new Error('useGlMap must be used inside <GlMap>');
    }

    return map;
}

export function prefersReducedMotion(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}
