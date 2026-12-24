import { House, Route } from 'lucide-react';
import { Button } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { poiLook } from './poiGroups';
import type { Poi } from './pois';

export type PoiCardProps = {
    poi: Poi;
    /** Absent while directions are switched off. */
    onDirections?: () => void;
    onListingsNear: () => void;
};

/** What a place's popup shows: what it is, the way there and what is for rent around it. */
export function PoiCard({ poi, onDirections, onListingsNear }: PoiCardProps) {
    const t = useT();
    const { icon: Icon, color } = poiLook(poi.group);
    const kind = t(poi.labelKey);

    return (
        <div className="w-60 space-y-2.5 text-left">
            <div className="flex items-start gap-2.5 pe-10">
                <span
                    className="flex size-9 shrink-0 items-center justify-center rounded-full text-white"
                    style={{ backgroundColor: color }}
                >
                    <Icon aria-hidden="true" className="size-5" />
                </span>
                <div className="min-w-0">
                    <p className="text-base leading-6 font-semibold break-words text-ink">
                        {poi.name ?? kind}
                    </p>
                    <p className="text-sm text-ink-muted">
                        {poi.name ? kind : t('map.poi.unnamed')}
                    </p>
                </div>
            </div>
            {onDirections ? (
                <Button
                    fullWidth
                    leadingIcon={
                        <Route aria-hidden="true" className="size-5" />
                    }
                    onClick={onDirections}
                >
                    {t('map.dir.title')}
                </Button>
            ) : null}
            <Button
                fullWidth
                variant="outline"
                leadingIcon={<House aria-hidden="true" className="size-5" />}
                onClick={onListingsNear}
            >
                {t('map.poi.listingsNear')}
            </Button>
        </div>
    );
}
