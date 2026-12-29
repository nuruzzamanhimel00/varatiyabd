import {
    BadgeCheck,
    Bath,
    BedDouble,
    ImageOff,
    MapPin,
    Maximize2,
    Navigation,
} from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { Badge } from '@/components/ui/Badge';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDistance, formatNumber, formatTaka } from '@/lib/format';
import { markListingPhoto } from '@/lib/listingPhoto';
import { publicNav } from '@/lib/nav';
import { cn } from '@/lib/utils';
import type { PropertyCardData } from '@/types/property';

export type { PropertyCardData } from '@/types/property';

export type PropertyCardProps = Omit<
    ComponentProps<'article'>,
    'children' | 'property'
> & {
    property: PropertyCardData;
    /**
     * Slot over the top-right of the image, e.g. a favourite button. It is a
     * SIBLING of the card link (never nested inside it) and sits above it.
     */
    actions?: ReactNode;
    /** Selected / hovered state, e.g. kept in sync with a map marker. */
    highlighted?: boolean;
    /** Override the details URL (defaults to `/properties/{slug}`). */
    href?: string;
    /** Load the image eagerly (above-the-fold cards only). */
    priority?: boolean;
};

/**
 * Property listing card.
 * The whole card is ONE link (the title link is stretched over the card), so
 * there are no nested links; `actions` stay clickable above it.
 * Layout is fixed (4:3 image, 2-line title) so grids never shift; the image is
 * lazy with width/height and falls back to a labelled placeholder.
 * States: default / hover (raised shadow, title underline) / focus-visible
 * (ring on the card when the title link has keyboard focus) / highlighted (green ring) /
 * no image / missing facts hidden / `status` badge for non-approved listings.
 * Price follows the locale: bn "৳ ২৮,০০০ / মাস", en "৳ 28,000 / month".
 */
export function PropertyCard({
    property,
    actions,
    highlighted = false,
    href,
    priority = false,
    className,
    ...props
}: PropertyCardProps) {
    const t = useT();
    const { locale } = useLocale();
    const detailsHref = href ?? `${publicNav.properties}/${property.slug}`;
    const showStatus = property.status && property.status !== 'approved';

    return (
        <article
            data-highlighted={highlighted || undefined}
            className={cn(
                'group relative flex h-full flex-col overflow-hidden rounded-card border border-line bg-surface shadow-card transition-[box-shadow,transform] duration-200 motion-safe:hover:-translate-y-1',
                'hover:shadow-raised has-[h3_a:focus-visible]:ring-2 has-[h3_a:focus-visible]:ring-brand-600 has-[h3_a:focus-visible]:ring-offset-2',
                highlighted && 'border-brand-600 ring-2 ring-brand-600',
                className,
            )}
            {...props}
        >
            <div className="relative aspect-[4/3] shrink-0 overflow-hidden bg-surface-sunken">
                {property.cover_url ? (
                    <img
                        src={property.cover_url}
                        alt=""
                        width={640}
                        height={480}
                        loading={priority ? 'eager' : 'lazy'}
                        decoding="async"
                        fetchPriority={priority ? 'high' : undefined}
                        data-listing-photo
                        className="size-full object-cover motion-safe:transition-transform motion-safe:duration-300 motion-safe:group-hover:scale-[1.03]"
                    />
                ) : (
                    <div className="flex size-full flex-col items-center justify-center gap-1 text-ink-muted">
                        <ImageOff aria-hidden="true" className="size-8" />
                        <span className="text-sm">{t('property.noPhoto')}</span>
                    </div>
                )}
                {showStatus ? (
                    <div className="absolute top-3 left-3">
                        <StatusBadge
                            status={property.status ?? ''}
                            className="shadow-sm"
                        />
                    </div>
                ) : null}
                {actions ? (
                    <div className="absolute top-2 right-2 z-10">{actions}</div>
                ) : null}
            </div>

            <div className="flex flex-1 flex-col gap-2 p-4">
                <div className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <span className="text-sm font-medium text-ink-muted">
                        {property.category_name}
                    </span>
                    {property.is_verified_owner ? (
                        <Badge
                            tone="brand"
                            icon={<BadgeCheck aria-hidden="true" />}
                        >
                            {t('property.verifiedOwner')}
                        </Badge>
                    ) : null}
                </div>

                <h3 className="line-clamp-2 min-h-14 text-lg leading-7 font-semibold text-ink">
                    <AppLink
                        href={detailsHref}
                        viewTransition
                        onClick={(event) =>
                            markListingPhoto(event.currentTarget)
                        }
                        className="underline-offset-4 group-hover:underline after:absolute after:inset-0 after:content-[''] focus-visible:outline-none"
                    >
                        {property.title}
                    </AppLink>
                </h3>

                <p className="flex items-start gap-1.5 text-sm text-ink-muted">
                    <MapPin
                        aria-hidden="true"
                        className="mt-1 size-4 shrink-0 text-brand-500"
                    />
                    <span className="min-w-0">{property.location_label}</span>
                </p>

                {property.distance_km != null ? (
                    <p className="flex items-center gap-1.5 text-sm font-medium text-ink-muted">
                        <Navigation
                            aria-hidden="true"
                            className="size-4 shrink-0 text-brand-500"
                        />
                        {t('property.distanceAway', {
                            distance: formatDistance(
                                property.distance_km,
                                locale,
                            ),
                        })}
                    </p>
                ) : null}

                <p className="mt-auto pt-1 text-xl font-semibold text-brand-700 tabular-nums">
                    {formatTaka(property.monthly_rent, locale)}
                    <span className="ml-1 text-sm font-medium text-ink-muted">
                        {t('property.perMonth')}
                    </span>
                </p>

                <ul className="flex flex-wrap gap-x-4 gap-y-1 border-t border-line pt-3 text-sm text-ink-muted">
                    {property.bedrooms != null ? (
                        <li className="flex items-center gap-1.5">
                            <BedDouble
                                aria-hidden="true"
                                className="size-4 text-ink-subtle"
                            />
                            {t('property.bedsShort', {
                                count: property.bedrooms,
                            })}
                        </li>
                    ) : null}
                    {property.bathrooms != null ? (
                        <li className="flex items-center gap-1.5">
                            <Bath
                                aria-hidden="true"
                                className="size-4 text-ink-subtle"
                            />
                            {t('property.bathsShort', {
                                count: property.bathrooms,
                            })}
                        </li>
                    ) : null}
                    {property.size_sqft != null ? (
                        <li className="flex items-center gap-1.5">
                            <Maximize2
                                aria-hidden="true"
                                className="size-4 text-ink-subtle"
                            />
                            {t('property.sqft', {
                                size: formatNumber(property.size_sqft, locale),
                            })}
                        </li>
                    ) : null}
                </ul>
            </div>
        </article>
    );
}
