import { ImageOff, MapPin, Navigation } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { PropertyCardFavourite } from '@/components/engagement/PropertyCardFavourite';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDistance, formatTaka } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import type { MapProperty } from '@/types/discovery';

export type PropertyMarkerPopupProps = {
    property: MapProperty;
};

/**
 * Preview card inside a map popup (SRS 7.5): image, title, rent, category,
 * location, distance, a favourite heart and a "View details" link. Rendered inside Leaflet's
 * popup via a React portal, so Inertia links and translations work as usual.
 */
export function PropertyMarkerPopup({ property }: PropertyMarkerPopupProps) {
    const t = useT();
    const { locale } = useLocale();

    return (
        <div className="w-60 space-y-2 text-left">
            <div className="relative aspect-[4/3] overflow-hidden rounded-control bg-surface-sunken">
                {property.cover_url ? (
                    <img
                        src={property.cover_url}
                        alt=""
                        width={240}
                        height={180}
                        loading="lazy"
                        className="size-full object-cover"
                    />
                ) : (
                    <div className="flex size-full flex-col items-center justify-center gap-1 text-ink-subtle">
                        <ImageOff aria-hidden="true" className="size-6" />
                        <span className="text-sm">{t('property.noPhoto')}</span>
                    </div>
                )}
                <div className="absolute top-2 right-2">
                    <PropertyCardFavourite property={property} />
                </div>
            </div>
            <p className="text-sm text-ink-muted">{property.category_name}</p>
            <p className="line-clamp-2 text-base leading-6 font-semibold text-ink">
                {property.title}
            </p>
            <p className="flex items-start gap-1.5 text-sm text-ink-muted">
                <MapPin
                    aria-hidden="true"
                    className="mt-0.5 size-4 shrink-0 text-brand-500"
                />
                {property.location_label}
            </p>
            {property.distance_km != null ? (
                <p className="flex items-center gap-1.5 text-sm font-medium text-ink-muted">
                    <Navigation
                        aria-hidden="true"
                        className="size-4 shrink-0 text-brand-500"
                    />
                    {t('property.distanceAway', {
                        distance: formatDistance(property.distance_km, locale),
                    })}
                </p>
            ) : null}
            <p className="text-lg font-semibold text-brand-700 tabular-nums">
                {formatTaka(property.monthly_rent, locale)}
                <span className="ml-1 text-sm font-medium text-ink-muted">
                    {t('property.perMonth')}
                </span>
            </p>
            <AppLink
                href={`${publicNav.properties}/${property.slug}`}
                className="inline-flex min-h-11 w-full items-center justify-center rounded-pill bg-brand-600 px-4 text-base font-semibold text-white hover:bg-brand-700"
            >
                {t('discovery.map.viewDetails')}
            </AppLink>
        </div>
    );
}
