import { LocateFixed } from 'lucide-react';
import { Alert, Button } from '@/components/ui';
import { useGeolocation } from '@/components/discovery/useGeolocation';
import { useT } from '@/hooks/useT';
import type { LatLng } from '@/types/discovery';

export type UserLocationControlProps = {
    /** Called with the visitor's position after the browser grants it. */
    onLocated: (position: LatLng) => void;
    /** Called when GPS cannot be used, so the page can open its manual fallback. */
    onFailed?: () => void;
    className?: string;
};

/**
 * "Use my location" button with a permission-aware message. The browser
 * prompt only appears on click. On failure it explains why and points to the
 * manual alternatives (pick an area, or click the map).
 */
export function UserLocationControl({
    onLocated,
    onFailed,
    className,
}: UserLocationControlProps) {
    const t = useT();
    const { status, locate, reset } = useGeolocation();

    const click = async () => {
        const position = await locate();

        if (position) {
            onLocated(position);
        } else {
            onFailed?.();
        }
    };

    const failed = ['denied', 'unavailable', 'timeout', 'unsupported'].includes(
        status,
    );

    return (
        <div className={className}>
            <Button
                variant="outline"
                loading={status === 'locating'}
                leadingIcon={
                    <LocateFixed aria-hidden="true" className="size-5" />
                }
                onClick={() => void click()}
            >
                {t('discovery.map.useMyLocation')}
            </Button>
            {failed ? (
                <Alert tone="warning" className="mt-3" onDismiss={reset}>
                    <p>{t(`discovery.geo.${status}`)}</p>
                    <p className="mt-1">{t('discovery.map.manualHint')}</p>
                </Alert>
            ) : null}
        </div>
    );
}
