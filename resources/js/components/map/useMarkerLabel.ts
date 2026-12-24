import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatTaka } from '@/lib/format';
import type { MapPoint } from '@/types/map';

/** Spoken name of a listing marker: "Flat, ৳ 15,000 a month". */
export function useMarkerLabel(): (point: MapPoint) => string {
    const t = useT();
    const { locale } = useLocale();

    return (point) =>
        t('map.marker.label', {
            type: t(`map.marker.type.${point.type}`),
            rent: formatTaka(point.rent, locale),
        });
}
