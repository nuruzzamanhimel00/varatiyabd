import { router } from '@inertiajs/react';
import { LocateFixed } from 'lucide-react';
import { Alert, Button } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizedHref } from '@/lib/locale';
import { publicNav } from '@/lib/nav';
import { isGeolocationFailure, useGeolocation } from './useGeolocation';

/** Opens the map search around the visitor; says why when the position is not available. */
export function NearMeButton({ className }: { className?: string }) {
    const t = useT();
    const { locale } = useLocale();
    const geolocation = useGeolocation();

    const nearMe = async () => {
        const position = await geolocation.locate();

        if (position) {
            router.get(localizedHref(publicNav.mapSearch, locale), {
                lat: Number(position.lat.toFixed(6)),
                lng: Number(position.lng.toFixed(6)),
            });
        }
    };

    return (
        <>
            <Button
                variant="outline"
                size="lg"
                loading={geolocation.status === 'locating'}
                leadingIcon={
                    <LocateFixed aria-hidden="true" className="size-5" />
                }
                onClick={() => void nearMe()}
                className={className}
            >
                {t('discovery.home.nearMe')}
            </Button>
            {isGeolocationFailure(geolocation.status) ? (
                <Alert
                    tone="warning"
                    className="basis-full"
                    onDismiss={geolocation.reset}
                >
                    {t(`discovery.geo.${geolocation.status}`)}
                </Alert>
            ) : null}
        </>
    );
}
