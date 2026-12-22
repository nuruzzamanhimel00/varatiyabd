import L from 'leaflet';
import { useEffect, useRef } from 'react';
import { Marker, Popup, useMap } from 'react-leaflet';
import type { MapProperty } from '@/types/discovery';
import { PropertyMarkerPopup } from './PropertyMarkerPopup';

const PIN_PATH =
    'M15 1C7.8 1 2 6.8 2 14c0 9.6 11.2 24 12.1 25.1a1.1 1.1 0 0 0 1.8 0C16.8 38 28 23.6 28 14 28 6.8 22.2 1 15 1z';

function pinIcon(highlighted: boolean): L.DivIcon {
    const fill = highlighted ? '#14532d' : '#16a34a';
    const size: [number, number] = highlighted ? [38, 50] : [30, 40];

    return L.divIcon({
        className: 'vbd-pin',
        html: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 30 40" width="${size[0]}" height="${size[1]}" aria-hidden="true"><path d="${PIN_PATH}" fill="${fill}" stroke="#ffffff" stroke-width="2"/><circle cx="15" cy="14" r="5" fill="#ffffff"/></svg>`,
        iconSize: size,
        iconAnchor: [size[0] / 2, size[1]],
        popupAnchor: [0, -size[1] + 4],
    });
}

const normalIcon = pinIcon(false);
const highlightedIcon = pinIcon(true);

export type MapMarkersProps = {
    properties: MapProperty[];
    /** Hovered or focused (in the list or on the map): bigger dark pin. */
    highlightedId: number | null;
    /** Chosen via a marker click or the list's "show on map": popup opens. */
    selectedId: number | null;
    onHighlight: (id: number | null) => void;
    onSelect: (id: number) => void;
};

/**
 * One marker per listing (no clustering; the API caps the count). Markers are
 * keyboard focusable by Leaflet, titled with the listing, and mirror the
 * list: highlight on hover/focus, popup + pan when selected.
 */
export function MapMarkers({
    properties,
    highlightedId,
    selectedId,
    onHighlight,
    onSelect,
}: MapMarkersProps) {
    const map = useMap();
    const markers = useRef(new Map<number, L.Marker>());

    useEffect(() => {
        if (selectedId === null) {
            return;
        }

        const marker = markers.current.get(selectedId);

        if (marker) {
            map.panTo(marker.getLatLng(), { animate: false });
            marker.openPopup();
        }
    }, [map, selectedId]);

    return (
        <>
            {properties.map((property) => (
                <Marker
                    key={property.id}
                    ref={(marker) => {
                        if (marker) {
                            markers.current.set(property.id, marker);
                        } else {
                            markers.current.delete(property.id);
                        }
                    }}
                    position={[property.latitude, property.longitude]}
                    alt={property.title}
                    icon={
                        property.id === highlightedId
                            ? highlightedIcon
                            : normalIcon
                    }
                    title={property.title}
                    zIndexOffset={property.id === highlightedId ? 1000 : 0}
                    eventHandlers={{
                        mouseover: () => onHighlight(property.id),
                        mouseout: () => onHighlight(null),
                        click: () => onSelect(property.id),
                    }}
                >
                    <Popup minWidth={240} maxWidth={260}>
                        <PropertyMarkerPopup property={property} />
                    </Popup>
                </Marker>
            ))}
        </>
    );
}
