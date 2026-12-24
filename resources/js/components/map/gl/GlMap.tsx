import 'maplibre-gl/dist/maplibre-gl.css';
import {
    AttributionControl,
    GPUInitializationError,
    Map as MapLibreMap,
    ScaleControl,
    setWorkerUrl,
} from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Skeleton } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import type { MapPageConfig, MapStyleId } from '@/types/map';
import { GlMapContext, prefersReducedMotion } from './GlMapContext';
import { MIN_ZOOM_3D, TILT_3D, loadStyle, rasterStyle } from './mapStyles';
import type { RasterFallback } from './mapStyles';

setWorkerUrl(workerUrl);

export type GlMapProps = {
    config: MapPageConfig;
    raster: RasterFallback;
    /** Latitude, longitude and Leaflet-scale zoom (MapLibre counts one lower). */
    center: [number, number];
    zoom: number;
    styleId: MapStyleId;
    label: string;
    /** This browser cannot draw WebGL maps. */
    onUnsupported: () => void;
    /** The chosen style could not be loaded; the raster map is shown instead. */
    onStyleFailed: () => void;
    children?: ReactNode;
};

/**
 * Owns one MapLibre map: creation, style switching, resizing and clean-up.
 * Children draw on it through `useGlMap()`; they mount once the map exists and
 * re-add their own sources on `style.load`, because a style change drops them.
 */
export function GlMap({
    config,
    raster,
    center,
    zoom,
    styleId,
    label,
    onUnsupported,
    onStyleFailed,
    children,
}: GlMapProps) {
    const t = useT();
    const { locale } = useLocale();
    const container = useRef<HTMLDivElement>(null);
    const [map, setMap] = useState<MapLibreMap | null>(null);
    const [ready, setReady] = useState(false);

    const createMap = useEffectEvent((element: HTMLElement) => {
        try {
            return new MapLibreMap({
                container: element,
                style: { version: 8, sources: {}, layers: [] },
                center: [center[1], center[0]],
                zoom: zoom - 1,
                pitch: styleId === '3d' ? TILT_3D : 0,
                maxPitch: 70,
                minZoom: 4,
                maxZoom: 20,
                attributionControl: false,
                locale: {
                    'AttributionControl.ToggleAttribution':
                        t('map.attribution'),
                    'Map.Title': label,
                    'Popup.Close': t('map.closePopup'),
                },
            });
        } catch (error) {
            if (error instanceof GPUInitializationError) {
                onUnsupported();

                return null;
            }

            throw error;
        }
    });

    useEffect(() => {
        const element = container.current;

        if (!element) {
            return;
        }

        const instance = createMap(element);

        if (!instance) {
            return;
        }

        instance.addControl(new AttributionControl({ compact: true }));
        instance.addControl(new ScaleControl({ maxWidth: 96 }), 'bottom-left');
        // A missing tile or icon must not break the page; the next request may work.
        instance.on('error', (event) => {
            console.warn('Map:', event.error.message);
        });
        setMap(instance);

        return () => {
            setMap(null);
            instance.remove();
        };
    }, []);

    const applyStyle = useEffectEvent(
        async (target: MapLibreMap, signal: AbortSignal) => {
            let style;

            try {
                style = await loadStyle(
                    styleId,
                    config,
                    raster,
                    locale,
                    signal,
                );
            } catch {
                if (signal.aborted) {
                    return;
                }

                style = rasterStyle(raster);
                onStyleFailed();
            }

            if (signal.aborted) {
                return;
            }

            target.setStyle(style, { diff: false });
            setReady(true);
        },
    );

    const previousStyle = useRef(styleId);

    useEffect(() => {
        if (!map) {
            return;
        }

        const controller = new AbortController();

        void applyStyle(map, controller.signal);

        if (previousStyle.current !== styleId) {
            if (styleId === '3d') {
                map.easeTo({
                    pitch: TILT_3D,
                    zoom: Math.max(map.getZoom(), MIN_ZOOM_3D),
                    animate: !prefersReducedMotion(),
                });
            } else if (previousStyle.current === '3d') {
                map.easeTo({ pitch: 0, animate: !prefersReducedMotion() });
            }

            previousStyle.current = styleId;
        }

        return () => controller.abort();
    }, [map, styleId, locale]);

    return (
        <div className="absolute inset-0">
            <div ref={container} className="vbd-gl size-full" />
            {ready ? null : (
                <div className="pointer-events-none absolute inset-0">
                    <Skeleton className="size-full rounded-none" />
                    <span className="sr-only" role="status">
                        {t('map.loading')}
                    </span>
                </div>
            )}
            {map ? (
                <GlMapContext.Provider value={map}>
                    {children}
                </GlMapContext.Provider>
            ) : null}
        </div>
    );
}
