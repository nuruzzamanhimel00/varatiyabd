import { usePage } from '@inertiajs/react';
import {
    Armchair,
    Bath,
    BedDouble,
    BadgeCheck,
    Building,
    CalendarDays,
    Car,
    Check,
    MapPin,
    Route,
    Maximize2,
    ShieldAlert,
    Users,
} from 'lucide-react';
import { Suspense, lazy } from 'react';
import type { ReactNode } from 'react';
import { AdSlot } from '@/components/ads/AdSlot';
import { Breadcrumbs } from '@/components/discovery/Breadcrumbs';
import { Gallery } from '@/components/discovery/Gallery';
import { Seo } from '@/components/discovery/Seo';
import { ShareButton } from '@/components/discovery/ShareButton';
import { useIsClient } from '@/components/discovery/useIsClient';
import { ExtraSections } from '@/components/home/ExtraSections';
import { ListingEngagement } from '@/components/engagement/ListingEngagement';
import { PropertyCardFavourite } from '@/components/engagement/PropertyCardFavourite';
import { MoveInCost } from '@/components/property/MoveInCost';
import { PropertyCard } from '@/components/property/PropertyCard';
import { VisitRequestButton } from '@/components/visits/VisitRequestButton';
import { SellerVerificationBadge } from '@/components/seller/SellerVerificationBadge';
import {
    Alert,
    Avatar,
    Badge,
    ButtonLink,
    Card,
    CardBody,
    CardTitle,
    Skeleton,
} from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { PublicLayout } from '@/layouts/PublicLayout';
import { formatDate, formatNumber, formatTaka } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import { mapSearch } from '@/routes';
import type { PropertyDetail, SeoData } from '@/types/discovery';
import type { ListingEngagementData } from '@/types/engagement';
import type { ExtraSectionsData } from '@/types/home';
import type { PropertyCardData } from '@/types/property';
import type { SharedProps } from '@/types/shared';

const PropertyLocationMap = lazy(
    () => import('@/components/discovery/PropertyLocationMap'),
);

type Props = {
    property: PropertyDetail;
    nearby: PropertyCardData[];
    engagement: ListingEngagementData;
    /** Home page sections that are also on this page. */
    extra: ExtraSectionsData;
    seo: SeoData;
};

type Fact = { key: string; icon: ReactNode; label: string };

const SAFETY_TIPS = ['visit', 'noAdvance', 'documents', 'report'] as const;

export default function PropertyShow({
    property,
    nearby,
    engagement,
    extra,
    seo,
}: Props) {
    const t = useT();
    const { locale } = useLocale();
    const isClient = useIsClient();
    const { settings } = usePage<SharedProps>().props;

    const icon = (node: ReactNode) => (
        <span aria-hidden="true" className="text-brand-600 [&>svg]:size-5">
            {node}
        </span>
    );
    const facts: Fact[] = [];

    if (property.bedrooms !== null) {
        facts.push({
            key: 'beds',
            icon: icon(<BedDouble />),
            label: t('property.bedsShort', { count: property.bedrooms }),
        });
    }

    if (property.bathrooms !== null) {
        facts.push({
            key: 'baths',
            icon: icon(<Bath />),
            label: t('property.bathsShort', { count: property.bathrooms }),
        });
    }

    if (property.size_sqft !== null) {
        facts.push({
            key: 'size',
            icon: icon(<Maximize2 />),
            label: t('property.sqft', {
                size: formatNumber(property.size_sqft, locale),
            }),
        });
    }

    if (property.floor_number !== null) {
        facts.push({
            key: 'floor',
            icon: icon(<Building />),
            label:
                property.total_floors !== null
                    ? t('discovery.show.floorOf', {
                          floor: property.floor_number,
                          total: property.total_floors,
                      })
                    : t('discovery.show.floor', {
                          floor: property.floor_number,
                      }),
        });
    }

    if (property.furnishing) {
        facts.push({
            key: 'furnishing',
            icon: icon(<Armchair />),
            label: t(`discovery.furnishing.${property.furnishing}`),
        });
    }

    if (property.tenant_type) {
        facts.push({
            key: 'tenant',
            icon: icon(<Users />),
            label: t(`discovery.tenant.${property.tenant_type}`),
        });
    }

    if (property.has_parking) {
        facts.push({
            key: 'parking',
            icon: icon(<Car />),
            label: t('discovery.filters.parking'),
        });
    }

    if (property.available_from) {
        facts.push({
            key: 'available',
            icon: icon(<CalendarDays />),
            label: t('discovery.show.availableFrom', {
                date: formatDate(property.available_from, locale),
            }),
        });
    }

    const money: { key: string; value: number | null }[] = [
        { key: 'monthly_rent', value: property.monthly_rent },
        { key: 'advance_rent', value: property.advance_rent },
        { key: 'security_deposit', value: property.security_deposit },
        { key: 'service_charge', value: property.service_charge },
        { key: 'utility_bill', value: property.utility_bill },
        { key: 'other_charges', value: property.other_charges },
    ];

    const amenities = [
        ...property.amenities,
        ...(property.has_lift ? [t('discovery.filters.lift')] : []),
        ...(property.has_parking ? [t('discovery.filters.parking')] : []),
        ...(property.balcony
            ? [t('discovery.show.balcony', { count: property.balcony })]
            : []),
    ];

    const crumbs = [
        { label: t('nav.home'), href: publicNav.home },
        { label: t('nav.properties'), href: publicNav.properties },
        ...property.breadcrumbs.map((crumb) => ({
            label: crumb.label,
            href: crumb.url,
        })),
        { label: property.title },
    ];

    return (
        <>
            <Seo seo={seo} />

            <article className="mx-auto max-w-page px-4 py-6 sm:px-6 lg:px-8">
                <Breadcrumbs items={crumbs} />

                {property.is_rented ? (
                    <Alert
                        tone="warning"
                        title={t('discovery.show.rentedTitle')}
                        className="mt-4"
                    >
                        <p>{t('discovery.show.rentedBody')}</p>
                        <ButtonLink
                            href={publicNav.properties}
                            variant="outline"
                            size="sm"
                            className="mt-2"
                        >
                            {t('discovery.show.rentedAction')}
                        </ButtonLink>
                    </Alert>
                ) : null}

                <div className="mt-4 grid gap-x-8 gap-y-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="min-w-0 lg:col-start-1">
                        <Gallery
                            images={property.images}
                            title={property.title}
                        />
                    </div>

                    <section
                        aria-labelledby="property-title"
                        className="min-w-0 space-y-4 lg:col-start-1"
                    >
                        <div className="flex flex-wrap items-center gap-2">
                            {property.category.name ? (
                                <Badge tone="neutral">
                                    {property.category.name}
                                </Badge>
                            ) : null}
                            {property.category.subcategory ? (
                                <Badge tone="neutral">
                                    {property.category.subcategory}
                                </Badge>
                            ) : null}
                            {property.seller.is_verified ? (
                                <Badge
                                    tone="brand"
                                    icon={<BadgeCheck aria-hidden="true" />}
                                >
                                    {t('property.verifiedOwner')}
                                </Badge>
                            ) : null}
                        </div>

                        <h1
                            id="property-title"
                            className="text-2xl leading-snug font-bold text-ink sm:text-3xl"
                        >
                            {property.title}
                        </h1>

                        <p className="flex items-start gap-2 text-base text-ink-muted">
                            <MapPin
                                aria-hidden="true"
                                className="mt-1 size-5 shrink-0 text-brand-500"
                            />
                            <span>
                                {property.location.full_address ||
                                    property.location.label}
                            </span>
                        </p>

                        <p className="text-3xl font-bold text-brand-700 tabular-nums">
                            {formatTaka(property.monthly_rent, locale)}
                            <span className="ml-1.5 text-base font-medium text-ink-muted">
                                {t('property.perMonth')}
                            </span>
                        </p>

                        {facts.length > 0 ? (
                            <ul
                                aria-label={t('discovery.show.keyFacts')}
                                className="grid grid-cols-2 gap-x-4 gap-y-3 rounded-card border border-line bg-surface p-4 sm:grid-cols-3"
                            >
                                {facts.map((fact) => (
                                    <li
                                        key={fact.key}
                                        className="flex items-center gap-2 text-base text-ink"
                                    >
                                        {fact.icon}
                                        {fact.label}
                                    </li>
                                ))}
                            </ul>
                        ) : null}

                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <p className="text-sm text-ink-muted">
                                {property.published_at
                                    ? t('discovery.show.published', {
                                          date: formatDate(
                                              property.published_at,
                                              locale,
                                          ),
                                      })
                                    : null}
                                {property.updated_at
                                    ? ` · ${t('discovery.show.updated', {
                                          date: formatDate(
                                              property.updated_at,
                                              locale,
                                          ),
                                      })}`
                                    : null}
                            </p>
                            <ShareButton
                                title={property.title}
                                url={seo.canonical}
                            />
                        </div>
                    </section>

                    <aside
                        aria-label={t('discovery.show.sidebar')}
                        className="space-y-4 lg:col-start-2 lg:row-span-4 lg:row-start-1"
                    >
                        <div className="space-y-4 lg:sticky lg:top-20">
                            <Card>
                                <CardBody className="space-y-4">
                                    <p className="text-2xl font-bold text-brand-700 tabular-nums">
                                        {formatTaka(
                                            property.monthly_rent,
                                            locale,
                                        )}
                                        <span className="ml-1.5 text-sm font-medium text-ink-muted">
                                            {t('property.perMonth')}
                                        </span>
                                    </p>
                                    <ListingEngagement
                                        propertyId={property.id}
                                        propertyTitle={property.title}
                                        engagement={engagement}
                                    />
                                    <VisitRequestButton
                                        propertyId={property.id}
                                        propertyTitle={property.title}
                                        available={
                                            engagement.can_engage &&
                                            !engagement.is_owner
                                        }
                                    />
                                </CardBody>
                            </Card>

                            <Card as="section" aria-labelledby="seller-title">
                                <CardBody className="space-y-3">
                                    <CardTitle id="seller-title" as="h2">
                                        {t('discovery.seller.title')}
                                    </CardTitle>
                                    <div className="flex items-center gap-3">
                                        <Avatar
                                            name={property.seller.name ?? '?'}
                                            src={property.seller.avatar_url}
                                            size="lg"
                                        />
                                        <div className="min-w-0">
                                            <p className="text-base font-semibold break-words text-ink">
                                                {property.seller.name}
                                            </p>
                                            {property.seller.member_since ? (
                                                <p className="text-sm text-ink-muted">
                                                    {t(
                                                        'discovery.seller.memberSince',
                                                        {
                                                            date: formatDate(
                                                                property.seller
                                                                    .member_since,
                                                                locale,
                                                            ),
                                                        },
                                                    )}
                                                </p>
                                            ) : null}
                                        </div>
                                    </div>
                                    {property.seller.verification ? (
                                        <SellerVerificationBadge
                                            level={
                                                property.seller.verification
                                                    .level
                                            }
                                            explain
                                        />
                                    ) : null}
                                    {property.seller.profile_url ? (
                                        <ButtonLink
                                            href={property.seller.profile_url}
                                            variant="outline"
                                            size="sm"
                                        >
                                            {t('sellers.viewProfile')}
                                        </ButtonLink>
                                    ) : null}
                                </CardBody>
                            </Card>

                            <Card as="section" aria-labelledby="safety-title">
                                <CardBody className="space-y-3">
                                    <CardTitle id="safety-title" as="h2">
                                        <span className="inline-flex items-center gap-2">
                                            <ShieldAlert
                                                aria-hidden="true"
                                                className="size-5 text-warning-fg"
                                            />
                                            {t('discovery.safety.title')}
                                        </span>
                                    </CardTitle>
                                    <ul className="list-disc space-y-1.5 pl-5 text-sm leading-6 text-ink-muted">
                                        {SAFETY_TIPS.map((tip) => (
                                            <li key={tip}>
                                                {t(`discovery.safety.${tip}`)}
                                            </li>
                                        ))}
                                    </ul>
                                </CardBody>
                            </Card>

                            <AdSlot placement="details_sidebar" />
                        </div>
                    </aside>

                    <div className="min-w-0 space-y-8 lg:col-start-1">
                        <section aria-labelledby="description-title">
                            <h2
                                id="description-title"
                                className="text-xl font-semibold text-ink"
                            >
                                {t('discovery.show.description')}
                            </h2>
                            <p className="mt-2 text-base leading-7 break-words whitespace-pre-line text-ink">
                                {property.description}
                            </p>
                        </section>

                        <AdSlot placement="details_after_description" />

                        <section aria-labelledby="price-title">
                            <h2
                                id="price-title"
                                className="text-xl font-semibold text-ink"
                            >
                                {t('discovery.show.pricing')}
                            </h2>
                            <dl className="mt-3 grid gap-2 sm:grid-cols-2">
                                {money
                                    .filter((row) => row.value !== null)
                                    .map((row) => (
                                        <div
                                            key={row.key}
                                            className="flex items-center justify-between gap-3 rounded-control border border-line bg-surface px-4 py-3"
                                        >
                                            <dt className="text-base text-ink-muted">
                                                {t(
                                                    `discovery.money.${row.key}`,
                                                )}
                                            </dt>
                                            <dd className="text-base font-semibold text-ink tabular-nums">
                                                {formatTaka(
                                                    row.value ?? 0,
                                                    locale,
                                                )}
                                            </dd>
                                        </div>
                                    ))}
                            </dl>
                            {property.is_rented ? null : (
                                <MoveInCost property={property} />
                            )}
                        </section>

                        {property.attributes.length > 0 ? (
                            <section aria-labelledby="attributes-title">
                                <h2
                                    id="attributes-title"
                                    className="text-xl font-semibold text-ink"
                                >
                                    {t('discovery.show.details')}
                                </h2>
                                <dl className="mt-3 grid gap-2 sm:grid-cols-2">
                                    {property.attributes.map((attribute) => (
                                        <div
                                            key={attribute.label}
                                            className="flex items-center justify-between gap-3 rounded-control border border-line bg-surface px-4 py-3"
                                        >
                                            <dt className="text-base text-ink-muted">
                                                {attribute.label}
                                            </dt>
                                            <dd className="text-base font-semibold break-words text-ink">
                                                {attribute.value}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                            </section>
                        ) : null}

                        {amenities.length > 0 ? (
                            <section aria-labelledby="amenities-title">
                                <h2
                                    id="amenities-title"
                                    className="text-xl font-semibold text-ink"
                                >
                                    {t('discovery.show.amenities')}
                                </h2>
                                <ul className="mt-3 grid gap-2 sm:grid-cols-2">
                                    {amenities.map((amenity) => (
                                        <li
                                            key={amenity}
                                            className="flex items-center gap-2 text-base text-ink"
                                        >
                                            <Check
                                                aria-hidden="true"
                                                className="size-5 shrink-0 text-brand-600"
                                            />
                                            {amenity}
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        ) : null}

                        <section aria-labelledby="location-title">
                            <h2
                                id="location-title"
                                className="text-xl font-semibold text-ink"
                            >
                                {t('discovery.show.location')}
                            </h2>
                            <p className="mt-2 text-base text-ink-muted">
                                {property.location.full_address}
                            </p>
                            {property.coordinates ? (
                                <div className="mt-3">
                                    {isClient ? (
                                        <Suspense
                                            fallback={
                                                <Skeleton className="h-72 w-full rounded-card" />
                                            }
                                        >
                                            <PropertyLocationMap
                                                position={property.coordinates}
                                                title={property.title}
                                                className="h-72"
                                            />
                                        </Suspense>
                                    ) : (
                                        <Skeleton className="h-72 w-full rounded-card" />
                                    )}
                                    <p className="mt-2 text-sm text-ink-muted">
                                        {t('discovery.show.mapNote')}
                                    </p>
                                    {settings.map.enabled &&
                                    settings.map.directions ? (
                                        <ButtonLink
                                            className="mt-3"
                                            variant="outline"
                                            href={mapSearch.url({
                                                query: { to: property.id },
                                            })}
                                            leadingIcon={
                                                <Route
                                                    aria-hidden="true"
                                                    className="size-5"
                                                />
                                            }
                                        >
                                            {t('map.dir.title')}
                                        </ButtonLink>
                                    ) : null}
                                </div>
                            ) : null}
                        </section>
                    </div>
                </div>

                <AdSlot placement="details_before_similar" className="mt-10" />

                {nearby.length > 0 ? (
                    <section
                        aria-labelledby="nearby-title"
                        className="mt-10 border-t border-line pt-8"
                    >
                        <h2
                            id="nearby-title"
                            className="text-xl font-semibold text-ink"
                        >
                            {t('discovery.show.nearby')}
                        </h2>
                        <ul className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {nearby.map((item) => (
                                <li key={item.id}>
                                    <PropertyCard
                                        property={item}
                                        actions={
                                            <PropertyCardFavourite
                                                property={item}
                                            />
                                        }
                                    />
                                </li>
                            ))}
                        </ul>
                    </section>
                ) : null}
            </article>
            <ExtraSections extra={extra} place="listing" />
        </>
    );
}

PropertyShow.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
