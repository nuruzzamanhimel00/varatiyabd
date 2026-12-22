import type { LatLngTuple } from 'leaflet';
import { LocateFixed } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Marker, useMap, useMapEvents } from 'react-leaflet';
import { FormField } from '@/components/ui/FormField';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { Input } from '@/components/ui/Input';
import { useT } from '@/hooks/useT';
import { toLatinDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { BaseMap } from './BaseMap';

export type LocationBounds = {
    lat: [number, number];
    lng: [number, number];
};

export type LocationPickerProps = {
    latitude: number | null;
    longitude: number | null;
    onChange: (latitude: number, longitude: number) => void;
    /** Bangladesh bounding box; points outside are refused. */
    bounds: LocationBounds;
    latitudeError?: string;
    longitudeError?: string;
    disabled?: boolean;
    className?: string;
};

type LocateState = 'idle' | 'loading' | 'denied' | 'unavailable' | 'outside';

const ZOOM_ON_PICK = 16;

function round(value: number): number {
    return Math.round(value * 1_000_000) / 1_000_000;
}

function inside(bounds: LocationBounds, lat: number, lng: number): boolean {
    return (
        lat >= bounds.lat[0] &&
        lat <= bounds.lat[1] &&
        lng >= bounds.lng[0] &&
        lng <= bounds.lng[1]
    );
}

function ClickToPlace({
    onPick,
    disabled,
}: {
    onPick: (lat: number, lng: number) => void;
    disabled?: boolean;
}) {
    useMapEvents({
        click(event) {
            if (!disabled) {
                onPick(event.latlng.lat, event.latlng.lng);
            }
        },
    });

    return null;
}

function FollowPoint({ point }: { point: LatLngTuple | null }) {
    const map = useMap();
    const lat = point?.[0];
    const lng = point?.[1];

    useEffect(() => {
        if (lat !== undefined && lng !== undefined) {
            map.setView([lat, lng], Math.max(map.getZoom(), ZOOM_ON_PICK - 2));
        }
    }, [map, lat, lng]);

    return null;
}

/**
 * Map + coordinate inputs for choosing a property location. Click the map or
 * drag the marker; "use my location" asks the browser for permission and
 * falls back to a message when it is denied or unavailable. Typed coordinates
 * are an equal alternative (keyboard and screen reader users). The server
 * validates the Bangladesh bounds again.
 */
export function LocationPicker({
    latitude,
    longitude,
    onChange,
    bounds,
    latitudeError,
    longitudeError,
    disabled,
    className,
}: LocationPickerProps) {
    const t = useT();
    const [locate, setLocate] = useState<LocateState>('idle');
    const [outside, setOutside] = useState(false);
    const [typed, setTyped] = useState<{ lat: string; lng: string } | null>(
        null,
    );

    const point: LatLngTuple | null =
        latitude !== null && longitude !== null ? [latitude, longitude] : null;

    function place(lat: number, lng: number, keepTyped = false): void {
        if (!inside(bounds, lat, lng)) {
            setOutside(true);

            return;
        }

        setOutside(false);

        if (!keepTyped) {
            setTyped(null);
        }

        onChange(round(lat), round(lng));
    }

    function locateMe(): void {
        if (!('geolocation' in navigator)) {
            setLocate('unavailable');

            return;
        }

        setLocate('loading');
        navigator.geolocation.getCurrentPosition(
            (position) => {
                const { latitude: lat, longitude: lng } = position.coords;

                if (!inside(bounds, lat, lng)) {
                    setLocate('outside');

                    return;
                }

                setLocate('idle');
                place(lat, lng);
            },
            (error) =>
                setLocate(
                    error.code === error.PERMISSION_DENIED
                        ? 'denied'
                        : 'unavailable',
                ),
            { enableHighAccuracy: true, timeout: 10_000, maximumAge: 60_000 },
        );
    }

    function commitTyped(next: { lat: string; lng: string }): void {
        setTyped(next);
        const lat = Number(toLatinDigits(next.lat.trim()));
        const lng = Number(toLatinDigits(next.lng.trim()));

        if (
            next.lat.trim() !== '' &&
            next.lng.trim() !== '' &&
            Number.isFinite(lat) &&
            Number.isFinite(lng)
        ) {
            place(lat, lng, true);
        }
    }

    const message =
        locate === 'denied'
            ? t('properties.map.denied')
            : locate === 'unavailable'
              ? t('properties.map.unavailable')
              : locate === 'outside'
                ? t('properties.map.outsideBangladesh')
                : outside
                  ? t('properties.map.outsideBangladesh')
                  : null;

    return (
        <div className={cn('space-y-3', className)}>
            <div className="flex flex-wrap items-center gap-3">
                <Button
                    variant="outline"
                    size="sm"
                    onClick={locateMe}
                    loading={locate === 'loading'}
                    disabled={disabled}
                    leadingIcon={
                        <LocateFixed aria-hidden="true" className="size-5" />
                    }
                >
                    {t('properties.map.useMyLocation')}
                </Button>
                <p className="text-sm text-ink-muted">
                    {t('properties.map.hint')}
                </p>
            </div>

            {message ? <Alert tone="warning">{message}</Alert> : null}

            <div
                role="group"
                aria-label={t('properties.map.label')}
                className="overflow-hidden rounded-lg border border-line"
            >
                <BaseMap
                    className="h-72 sm:h-96"
                    scrollWheelZoom={false}
                    {...(point ? { center: point, zoom: ZOOM_ON_PICK } : {})}
                >
                    <ClickToPlace onPick={place} disabled={disabled} />
                    <FollowPoint point={point} />
                    {point ? (
                        <Marker
                            position={point}
                            title={t('map.pickedLocation')}
                            alt={t('map.pickedLocation')}
                            draggable={!disabled}
                            eventHandlers={{
                                dragend(event) {
                                    const position = (
                                        event.target as {
                                            getLatLng: () => {
                                                lat: number;
                                                lng: number;
                                            };
                                        }
                                    ).getLatLng();
                                    place(position.lat, position.lng);
                                },
                            }}
                        />
                    ) : null}
                </BaseMap>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <FormField
                    label={t('properties.map.latitude')}
                    error={latitudeError}
                    helper={t('properties.map.latitudeHelper')}
                >
                    <Input
                        name="latitude"
                        inputMode="decimal"
                        autoComplete="off"
                        disabled={disabled}
                        onBlur={() => setTyped(null)}
                        value={
                            typed?.lat ??
                            (latitude === null ? '' : String(latitude))
                        }
                        onChange={(event) =>
                            commitTyped({
                                lat: event.target.value,
                                lng:
                                    typed?.lng ??
                                    (longitude === null
                                        ? ''
                                        : String(longitude)),
                            })
                        }
                    />
                </FormField>
                <FormField
                    label={t('properties.map.longitude')}
                    error={longitudeError}
                    helper={t('properties.map.longitudeHelper')}
                >
                    <Input
                        name="longitude"
                        inputMode="decimal"
                        autoComplete="off"
                        disabled={disabled}
                        onBlur={() => setTyped(null)}
                        value={
                            typed?.lng ??
                            (longitude === null ? '' : String(longitude))
                        }
                        onChange={(event) =>
                            commitTyped({
                                lat:
                                    typed?.lat ??
                                    (latitude === null ? '' : String(latitude)),
                                lng: event.target.value,
                            })
                        }
                    />
                </FormField>
            </div>
        </div>
    );
}
