import { useLocale } from '@/hooks/useLocale';
import { formatRentShort } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { MapPoint } from '@/types/map';
import { MARKER_TYPES } from '../markerTypes';
import { useMarkerLabel } from '../useMarkerLabel';
import { GlMarker } from './GlMarker';

/** Pixels from the marker's tip (the listing) to its top edge. */
export const RENT_MARKER_HEIGHT = 44;

export type RentMarkerProps = {
    point: MapPoint;
    /** Hovered, focused or selected, here or in the list. */
    active: boolean;
    /** The mouse or the keyboard reached the marker (true) or left it (false). */
    onPreview: (point: MapPoint, entered: boolean) => void;
    onSelect: (id: number) => void;
};

/** A listing on the map: type icon and short rent, e.g. "৳১৫ হাজার". */
export function RentMarker({
    point,
    active,
    onPreview,
    onSelect,
}: RentMarkerProps) {
    const { locale } = useLocale();
    const label = useMarkerLabel();
    const { icon: Icon, color } = MARKER_TYPES[point.type];

    return (
        <GlMarker
            lat={point.lat}
            lng={point.lng}
            anchor="bottom"
            zIndex={active ? 4 : 1}
        >
            <button
                type="button"
                aria-label={label(point)}
                onPointerEnter={(event) => {
                    if (event.pointerType === 'mouse') {
                        onPreview(point, true);
                    }
                }}
                onPointerLeave={(event) => {
                    if (event.pointerType === 'mouse') {
                        onPreview(point, false);
                    }
                }}
                onFocus={(event) => {
                    if (event.currentTarget.matches(':focus-visible')) {
                        onPreview(point, true);
                    }
                }}
                onBlur={() => onPreview(point, false)}
                onClick={() => onSelect(point.id)}
                className="relative block h-11 cursor-pointer rounded-pill pb-2"
            >
                <span
                    aria-hidden="true"
                    className={cn(
                        'relative z-1 flex h-9 items-center gap-1.5 rounded-pill border-2 ps-1 pe-3 text-sm font-bold whitespace-nowrap shadow-card',
                        active
                            ? 'border-white bg-brand-900 text-white'
                            : 'border-white bg-surface text-ink',
                    )}
                >
                    <span
                        className="flex size-6 items-center justify-center rounded-full text-white"
                        style={{ backgroundColor: color }}
                    >
                        <Icon className="size-3.5" strokeWidth={2.5} />
                    </span>
                    {formatRentShort(point.rent, locale)}
                </span>
                <span
                    aria-hidden="true"
                    className={cn(
                        'absolute bottom-1 left-1/2 size-3 -translate-x-1/2 rotate-45 shadow-card',
                        active ? 'bg-brand-900' : 'bg-surface',
                    )}
                />
            </button>
        </GlMarker>
    );
}
