import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { GlMarker } from './GlMarker';

export type Cluster = {
    id: number;
    lat: number;
    lng: number;
    count: number;
};

/** Several listings close together; choosing it zooms in until they separate. */
export function ClusterMarker({
    cluster,
    onOpen,
}: {
    cluster: Cluster;
    onOpen: (cluster: Cluster) => void;
}) {
    const t = useT();
    const { locale } = useLocale();
    const { count } = cluster;

    return (
        <GlMarker lat={cluster.lat} lng={cluster.lng} zIndex={2}>
            <button
                type="button"
                aria-label={t('map.marker.cluster', {
                    count: formatNumber(count, locale),
                })}
                onClick={() => onOpen(cluster)}
                className={cn(
                    'flex cursor-pointer items-center justify-center rounded-full border-3 border-white bg-brand-700 font-bold text-white tabular-nums shadow-raised hover:bg-brand-800',
                    count < 10
                        ? 'size-11 text-base'
                        : count < 100
                          ? 'size-13 text-lg'
                          : 'size-16 text-lg',
                )}
            >
                {formatNumber(count, locale)}
            </button>
        </GlMarker>
    );
}
