import {
    LocateFixed,
    Maximize,
    Minimize,
    Minus,
    Navigation2,
    Plus,
    RotateCcw,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import { prefersReducedMotion, useGlMap } from './GlMapContext';

export type MapControlsProps = {
    /** Absent when "My location" is switched off by the admin. */
    onLocate?: () => void;
    locating: boolean;
    onReset: () => void;
    /** The element that goes full screen (map plus everything drawn over it). */
    fullscreenTarget: () => HTMLElement | null;
    className?: string;
};

type ControlButtonProps = {
    label: string;
    onClick: () => void;
    busy?: boolean;
    children: ReactNode;
};

function ControlButton({ label, onClick, busy, children }: ControlButtonProps) {
    return (
        <button
            type="button"
            aria-label={label}
            title={label}
            aria-busy={busy || undefined}
            onClick={onClick}
            className="inline-flex size-11 items-center justify-center text-ink hover:bg-surface-sunken focus-visible:z-10"
        >
            {children}
        </button>
    );
}

const GROUP =
    'flex flex-col divide-y divide-line overflow-hidden rounded-control border border-line bg-surface shadow-card';

/** Zoom, compass, full screen, "my location" and reset, with 44px targets. */
export function MapControls({
    onLocate,
    locating,
    onReset,
    fullscreenTarget,
    className,
}: MapControlsProps) {
    const t = useT();
    const map = useGlMap();
    const [bearing, setBearing] = useState(() => map.getBearing());
    const [tilted, setTilted] = useState(() => map.getPitch() > 0);
    const [fullscreen, setFullscreen] = useState(false);

    useEffect(() => {
        const onRotate = () => setBearing(map.getBearing());
        const onPitch = () => setTilted(map.getPitch() > 0);
        const onFullscreen = () =>
            setFullscreen(document.fullscreenElement !== null);

        map.on('rotate', onRotate);
        map.on('pitch', onPitch);
        document.addEventListener('fullscreenchange', onFullscreen);

        return () => {
            map.off('rotate', onRotate);
            map.off('pitch', onPitch);
            document.removeEventListener('fullscreenchange', onFullscreen);
        };
    }, [map]);

    const zoomBy = (step: number) =>
        map.easeTo(
            {
                zoom: map.getZoom() + step,
                animate: !prefersReducedMotion(),
                duration: 250,
            },
            { byVisitor: true },
        );

    const toggleFullscreen = () => {
        if (document.fullscreenElement) {
            void document.exitFullscreen();
        } else {
            void fullscreenTarget()?.requestFullscreen();
        }
    };

    const turned = Math.abs(bearing) > 0.5 || tilted;

    return (
        <div
            role="group"
            aria-label={t('map.controls')}
            className={cn(
                'absolute top-3 right-3 z-10 flex flex-col gap-2',
                className,
            )}
        >
            <div className={GROUP}>
                <ControlButton
                    label={t('map.zoomIn')}
                    onClick={() => zoomBy(1)}
                >
                    <Plus aria-hidden="true" className="size-5" />
                </ControlButton>
                <ControlButton
                    label={t('map.zoomOut')}
                    onClick={() => zoomBy(-1)}
                >
                    <Minus aria-hidden="true" className="size-5" />
                </ControlButton>
                <ControlButton
                    label={t('map.compass')}
                    onClick={() =>
                        map.easeTo({
                            bearing: 0,
                            pitch: 0,
                            animate: !prefersReducedMotion(),
                        })
                    }
                >
                    <Navigation2
                        aria-hidden="true"
                        className={cn(
                            'size-5',
                            turned
                                ? 'fill-brand-600 text-brand-700'
                                : 'text-ink-muted',
                        )}
                        style={{ transform: `rotate(${-bearing}deg)` }}
                    />
                </ControlButton>
            </div>
            <div className={GROUP}>
                {onLocate ? (
                    <ControlButton
                        label={t('map.myLocation')}
                        onClick={onLocate}
                        busy={locating}
                    >
                        <LocateFixed
                            aria-hidden="true"
                            className={cn(
                                'size-5 text-brand-700',
                                locating && 'animate-pulse',
                            )}
                        />
                    </ControlButton>
                ) : null}
                <ControlButton label={t('map.reset')} onClick={onReset}>
                    <RotateCcw aria-hidden="true" className="size-5" />
                </ControlButton>
                {document.fullscreenEnabled ? (
                    <ControlButton
                        label={t(
                            fullscreen
                                ? 'map.exitFullscreen'
                                : 'map.fullscreen',
                        )}
                        onClick={toggleFullscreen}
                    >
                        {fullscreen ? (
                            <Minimize aria-hidden="true" className="size-5" />
                        ) : (
                            <Maximize aria-hidden="true" className="size-5" />
                        )}
                    </ControlButton>
                ) : null}
            </div>
        </div>
    );
}
