import { usePropertyCard } from '@/components/discovery/usePropertyCard';
import { Skeleton } from '@/components/ui';
import { useT } from '@/hooks/useT';
import type { MapProperty } from '@/types/discovery';
import { PropertyMarkerPopup } from './PropertyMarkerPopup';

export type PropertyPreviewProps = {
    id: number;
    /** Cards that are already loaded (the list); others are fetched. */
    known: MapProperty[];
    /** Distance from the search centre, when there is one. */
    distanceKm: number | null;
    onDirections?: (property: MapProperty) => void;
};

/** What a marker's popup shows: the listing's card, or its loading / missing state. */
export function PropertyPreview({
    id,
    known,
    distanceKm,
    onDirections,
}: PropertyPreviewProps) {
    const t = useT();
    const { status, card } = usePropertyCard(id, known);

    if (card) {
        return (
            <PropertyMarkerPopup
                property={{ ...card, distance_km: distanceKm }}
                onDirections={onDirections}
            />
        );
    }

    if (status === 'gone' || status === 'error') {
        return (
            <p role="status" className="w-60 py-3 pe-10 text-base text-ink">
                {t(`map.preview.${status}`)}
            </p>
        );
    }

    return (
        <div className="w-60 space-y-2" role="status">
            <span className="sr-only">{t('common.loading')}</span>
            <Skeleton className="aspect-2/1 w-full" />
            <Skeleton className="h-5 w-24" />
            <Skeleton className="h-12 w-full" />
            <Skeleton className="h-5 w-40" />
            <Skeleton className="h-7 w-32" />
            <Skeleton className="h-11 w-full" />
        </div>
    );
}
