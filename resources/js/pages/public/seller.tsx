import { router } from '@inertiajs/react';
import { Building2, CalendarDays, MapPin, Store } from 'lucide-react';
import type { ReactNode } from 'react';
import { Breadcrumbs } from '@/components/discovery/Breadcrumbs';
import { Seo } from '@/components/discovery/Seo';
import { useNavigationState } from '@/components/discovery/useNavigationState';
import { PropertyCardFavourite } from '@/components/engagement/PropertyCardFavourite';
import { CountUp } from '@/components/motion/CountUp';
import { PropertyCard } from '@/components/property/PropertyCard';
import { PropertyCardSkeletonGrid } from '@/components/property/PropertyCardSkeleton';
import { ReviewsSection } from '@/components/reviews/ReviewsSection';
import { SellerVerificationBadge } from '@/components/seller/SellerVerificationBadge';
import {
    Alert,
    Avatar,
    Badge,
    Button,
    ButtonLink,
    EmptyState,
    Pagination,
} from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { PublicLayout } from '@/layouts/PublicLayout';
import { formatDate, formatTaka } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import type { SellerReviewsProps } from '@/types/reviews';
import type { SellerPageProps } from '@/types/seller';

export default function SellerProfile({
    seller,
    listings,
    previous,
    seo,
    reviews,
}: SellerPageProps & { reviews?: SellerReviewsProps }) {
    const t = useT();
    const { locale } = useLocale();
    const { busy, failed, clearFailed } = useNavigationState();

    return (
        <>
            <Seo seo={seo} />

            <div className="mx-auto max-w-page px-4 py-6 sm:px-6 lg:px-8">
                <Breadcrumbs
                    items={[
                        { label: t('nav.home'), href: publicNav.home },
                        { label: seller.name },
                    ]}
                />

                <header className="mt-4 flex flex-col gap-5 rounded-card border border-line bg-surface p-5 shadow-card sm:flex-row sm:items-start sm:p-6">
                    <Avatar
                        name={seller.name}
                        src={seller.avatar_url}
                        className="size-20 text-3xl"
                    />

                    <div className="min-w-0 flex-1 space-y-3">
                        <h1 className="text-2xl leading-snug font-bold break-words text-ink sm:text-3xl">
                            {seller.name}
                        </h1>

                        <SellerVerificationBadge
                            level={seller.verification.level}
                            explain
                        />

                        <ul className="flex flex-wrap gap-x-5 gap-y-2 text-base text-ink-muted">
                            {seller.member_since ? (
                                <li className="flex items-center gap-1.5">
                                    <CalendarDays
                                        aria-hidden="true"
                                        className="size-4 text-brand-500"
                                    />
                                    {t('sellers.memberSince', {
                                        date: formatDate(
                                            seller.member_since,
                                            locale,
                                        ),
                                    })}
                                </li>
                            ) : null}
                            <li className="flex items-center gap-1.5">
                                <Building2
                                    aria-hidden="true"
                                    className="size-4 text-brand-500"
                                />
                                <CountUp value={seller.active_count}>
                                    {(count) =>
                                        t('sellers.stats.active', {
                                            plural: seller.active_count,
                                            count,
                                        })
                                    }
                                </CountUp>
                            </li>
                            <li className="flex items-center gap-1.5">
                                <Store
                                    aria-hidden="true"
                                    className="size-4 text-brand-500"
                                />
                                <CountUp value={seller.previous_count}>
                                    {(count) =>
                                        t('sellers.stats.previous', {
                                            plural: seller.previous_count,
                                            count,
                                        })
                                    }
                                </CountUp>
                            </li>
                        </ul>

                        {seller.bio ? (
                            <section aria-labelledby="seller-about">
                                <h2
                                    id="seller-about"
                                    className="text-lg font-semibold text-ink"
                                >
                                    {t('sellers.about')}
                                </h2>
                                <p className="mt-1 max-w-prose text-base leading-7 break-words whitespace-pre-line text-ink">
                                    {seller.bio}
                                </p>
                            </section>
                        ) : null}

                        <p className="max-w-prose text-sm leading-6 text-ink-muted">
                            {t('sellers.contactNote')}
                        </p>
                    </div>
                </header>

                <section
                    aria-labelledby="seller-active"
                    aria-busy={busy}
                    className="mt-8 space-y-4"
                >
                    <h2
                        id="seller-active"
                        className="text-xl font-semibold text-ink"
                    >
                        {t('sellers.active.title')}
                    </h2>

                    {failed ? (
                        <Alert
                            tone="danger"
                            title={t('discovery.error.title')}
                            onDismiss={clearFailed}
                        >
                            <p>{t('discovery.error.body')}</p>
                            <Button
                                className="mt-2"
                                size="sm"
                                variant="outline"
                                onClick={() => router.reload()}
                            >
                                {t('common.retry')}
                            </Button>
                        </Alert>
                    ) : null}

                    {busy ? (
                        <PropertyCardSkeletonGrid
                            count={6}
                            className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
                        />
                    ) : listings.data.length === 0 ? (
                        <EmptyState
                            icon={<MapPin />}
                            headingAs="h3"
                            title={t('sellers.active.empty.title')}
                            description={t('sellers.active.empty.body')}
                            action={
                                <ButtonLink href={publicNav.properties}>
                                    {t('nav.properties')}
                                </ButtonLink>
                            }
                        />
                    ) : (
                        <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            {listings.data.map((property, index) => (
                                <li key={property.id}>
                                    <PropertyCard
                                        property={property}
                                        priority={index < 3}
                                        actions={
                                            <PropertyCardFavourite
                                                property={property}
                                            />
                                        }
                                    />
                                </li>
                            ))}
                        </ul>
                    )}

                    {busy ? null : (
                        <Pagination links={listings.links} className="pt-2" />
                    )}
                </section>

                {previous.length > 0 ? (
                    <section
                        aria-labelledby="seller-previous"
                        className="mt-10 border-t border-line pt-6"
                    >
                        <h2
                            id="seller-previous"
                            className="text-xl font-semibold text-ink"
                        >
                            {t('sellers.previous.title')}
                        </h2>
                        <p className="mt-1 text-base text-ink-muted">
                            {t('sellers.previous.hint')}
                        </p>

                        <ul className="mt-4 grid gap-3 sm:grid-cols-2">
                            {previous.map((listing) => (
                                <li
                                    key={listing.id}
                                    className="flex flex-col gap-1.5 rounded-card border border-line bg-surface-sunken p-4 text-ink-muted"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="text-sm">
                                            {listing.category_name}
                                        </span>
                                        <Badge tone="neutral">
                                            {t(
                                                `sellers.previous.${listing.status}`,
                                            )}
                                        </Badge>
                                    </div>
                                    <p className="line-clamp-2 text-base font-semibold break-words text-ink">
                                        {listing.title}
                                    </p>
                                    {listing.location_label ? (
                                        <p className="flex items-start gap-1.5 text-sm">
                                            <MapPin
                                                aria-hidden="true"
                                                className="mt-0.5 size-4 shrink-0"
                                            />
                                            <span className="min-w-0">
                                                {listing.location_label}
                                            </span>
                                        </p>
                                    ) : null}
                                    <p className="text-base tabular-nums">
                                        {formatTaka(
                                            listing.monthly_rent,
                                            locale,
                                        )}
                                        <span className="ml-1 text-sm">
                                            {t('property.perMonth')}
                                        </span>
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </section>
                ) : null}

                {reviews ? <ReviewsSection reviews={reviews} /> : null}
            </div>
        </>
    );
}

SellerProfile.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
