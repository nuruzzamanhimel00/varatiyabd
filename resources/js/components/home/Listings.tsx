import { House } from 'lucide-react';
import { Fragment } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { PropertyCardFavourite } from '@/components/engagement/PropertyCardFavourite';
import { PropertyCard } from '@/components/property/PropertyCard';
import { ButtonLink, EmptyState } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { dashboardNav } from '@/lib/nav';
import { index as propertiesIndex } from '@/routes/properties';
import type { PropertyCardData } from '@/types/property';
import { SectionHeading } from './SectionHeading';

export type ListingsProps = {
    id: string;
    title: string;
    subtitle: string;
    properties: PropertyCardData[];
    /** Shown after the first row (an ad). */
    between?: ReactNode;
    className?: string;
};

/** Listing cards (a row to swipe on phones, a grid from 640px) with a link to the full search; an invitation to post when there are none. */
export function Listings({
    id,
    title,
    subtitle,
    properties,
    between,
    className,
}: ListingsProps) {
    const t = useT();

    return (
        <section aria-labelledby={id} className={className}>
            <div className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8 lg:py-section-lg">
                <SectionHeading
                    id={id}
                    title={title}
                    subtitle={subtitle}
                    action={
                        properties.length > 0 ? (
                            <AppLink
                                href={propertiesIndex.url()}
                                className="inline-flex min-h-11 items-center gap-1 text-base font-semibold text-brand-700 underline-offset-4 hover:underline"
                            >
                                {t('common.viewAll')}
                            </AppLink>
                        ) : null
                    }
                />
                {properties.length === 0 ? (
                    <EmptyState
                        className="mt-6"
                        icon={<House />}
                        title={t('discovery.home.latestEmptyTitle')}
                        description={t('discovery.home.latestEmptyBody')}
                        action={
                            <ButtonLink href={dashboardNav.createProperty}>
                                {t('nav.postProperty')}
                            </ButtonLink>
                        }
                    />
                ) : (
                    <ul className="-mx-4 mt-6 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pb-3 sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-5 sm:overflow-visible sm:px-0 sm:pb-0 lg:mt-8 lg:grid-cols-4">
                        {properties.map((property, index) => (
                            <Fragment key={property.id}>
                                <li className="w-4/5 shrink-0 snap-start sm:w-auto">
                                    <PropertyCard
                                        property={property}
                                        actions={
                                            <PropertyCardFavourite
                                                property={property}
                                            />
                                        }
                                    />
                                </li>
                                {index === 3 && properties.length > 4
                                    ? between
                                    : null}
                            </Fragment>
                        ))}
                    </ul>
                )}
            </div>
        </section>
    );
}
