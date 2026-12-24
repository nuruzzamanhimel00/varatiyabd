import { Popup } from 'maplibre-gl';
import type { Offset } from 'maplibre-gl';
import { useEffect, useEffectEvent, useState } from 'react';
import type { ReactNode } from 'react';
import { createPortal } from 'react-dom';
import { useGlMap } from './GlMapContext';

export type GlPopupProps = {
    lat: number;
    lng: number;
    /** Height of the marker, whose tip is the point. */
    markerHeight: number;
    /** Always open above the point; otherwise wherever there is room. */
    above: boolean;
    onClose: () => void;
    children: ReactNode;
};

/** Room for the marker on whichever side of the point the popup opens. */
function offsets(markerHeight: number): Offset {
    const side = 52;
    const middle = -markerHeight / 2;

    return {
        bottom: [0, -markerHeight],
        'bottom-left': [0, -markerHeight],
        'bottom-right': [0, -markerHeight],
        top: [0, 6],
        'top-left': [0, 6],
        'top-right': [0, 6],
        left: [side, middle],
        right: [-side, middle],
        center: [0, 0],
    };
}

export function GlPopup({
    lat,
    lng,
    markerHeight,
    above,
    onClose,
    children,
}: GlPopupProps) {
    const map = useGlMap();
    const [element] = useState(() => document.createElement('div'));
    const close = useEffectEvent(onClose);

    useEffect(() => {
        const popup = new Popup({
            anchor: above ? 'bottom' : undefined,
            offset: offsets(markerHeight),
            maxWidth: '280px',
            focusAfterOpen: false,
        })
            .setLngLat([lng, lat])
            .setDOMContent(element)
            .addTo(map);
        const onPopupClose = () => close();

        popup.on('close', onPopupClose);

        return () => {
            popup.off('close', onPopupClose);
            popup.remove();
        };
    }, [map, element, lat, lng, markerHeight, above]);

    return createPortal(children, element);
}
