import { useEffect, useState } from 'react';

/** False during server rendering and the first client render; true afterwards (for Leaflet). */
export function useIsClient(): boolean {
    const [isClient, setIsClient] = useState(false);

    useEffect(() => setIsClient(true), []);

    return isClient;
}
