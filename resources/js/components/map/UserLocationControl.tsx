import { LocateFixed } from 'lucide-react';
import { Alert, Button } from '@/components/ui';
import { isGeolocationFailure } from '@/components/discovery/useGeolocation';
import type { GeolocationStatus } from '@/components/discovery/useGeolocation';
import { useT } from '@/hooks/useT';

export type UserLocationControlProps = {
    status: GeolocationStatus;
    onLocate: () => void;
    onDismiss: () => void;
    className?: string;
};

/**
 * "Use my location" button with a permission-aware message. The browser
 * prompt only appears on click. On failure it explains why and points to the
 * manual alternatives (pick an area, or click the map).
 */
export function UserLocationControl({
    status,
    onLocate,
    onDismiss,
    className,
}: UserLocationControlProps) {
    const t = useT();

    return (
        <div className={className}>
            <Button
                variant="outline"
                loading={status === 'locating'}
                leadingIcon={
                    <LocateFixed aria-hidden="true" className="size-5" />
                }
                onClick={onLocate}
            >
                {t('discovery.map.useMyLocation')}
            </Button>
            {isGeolocationFailure(status) ? (
                <Alert tone="warning" className="mt-3" onDismiss={onDismiss}>
                    <p>{t(`discovery.geo.${status}`)}</p>
                    <p className="mt-1">{t('discovery.map.manualHint')}</p>
                </Alert>
            ) : null}
        </div>
    );
}
