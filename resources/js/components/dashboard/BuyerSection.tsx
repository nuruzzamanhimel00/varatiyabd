import { Heart, MessageSquare, Search } from 'lucide-react';
import { useId } from 'react';
import { PropertyCard } from '@/components/property/PropertyCard';
import { ButtonLink, EmptyState } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { index as favouritesIndex } from '@/routes/favourites';
import { index as inquiriesIndex } from '@/routes/inquiries';
import { index as propertiesIndex } from '@/routes/properties';
import type { BuyerOverview } from '@/types/dashboard';
import { InquiryList } from './InquiryList';
import { SectionCard } from './SectionCard';
import { StatCard } from './StatCard';

export type BuyerSectionProps = {
    overview: BuyerOverview;
};

/** Tenant half of the dashboard: saved listings, sent inquiries, search CTA. */
export function BuyerSection({ overview }: BuyerSectionProps) {
    const t = useT();
    const { locale } = useLocale();
    const headingId = useId();

    return (
        <section aria-labelledby={headingId} className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 id={headingId} className="text-xl font-bold text-ink">
                    {t('dashboard.buyer.heading')}
                </h2>
                <ButtonLink
                    href={propertiesIndex.url()}
                    leadingIcon={
                        <Search aria-hidden="true" className="size-5" />
                    }
                >
                    {t('dashboard.buyer.search')}
                </ButtonLink>
            </div>

            <ul className="grid gap-4 sm:grid-cols-2">
                <li>
                    <StatCard
                        label={t('dashboard.buyer.favourites')}
                        value={formatNumber(overview.favourites_count, locale)}
                        icon={<Heart />}
                        href={favouritesIndex.url()}
                    />
                </li>
                <li>
                    <StatCard
                        label={t('dashboard.buyer.sent')}
                        value={formatNumber(overview.inquiries.total, locale)}
                        icon={<MessageSquare />}
                        href={inquiriesIndex.url({ query: { tab: 'sent' } })}
                    />
                </li>
            </ul>

            <SectionCard
                title={t('dashboard.buyer.saved.title')}
                action={{
                    href: favouritesIndex.url(),
                    label: t('common.viewAll'),
                }}
            >
                {overview.saved.length === 0 ? (
                    <EmptyState
                        icon={<Heart />}
                        title={t('dashboard.buyer.saved.empty.title')}
                        description={t('dashboard.buyer.saved.empty.body')}
                        headingAs="h3"
                        className="py-8"
                        action={
                            <ButtonLink href={propertiesIndex.url()}>
                                {t('dashboard.buyer.search')}
                            </ButtonLink>
                        }
                    />
                ) : (
                    <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {overview.saved.map((property) => (
                            <li key={property.id}>
                                <PropertyCard property={property} />
                            </li>
                        ))}
                    </ul>
                )}
            </SectionCard>

            <SectionCard
                title={t('dashboard.inquiries.sent.title')}
                action={{
                    href: inquiriesIndex.url({ query: { tab: 'sent' } }),
                    label: t('common.viewAll'),
                }}
            >
                <InquiryList
                    inquiries={overview.inquiries.recent}
                    href={inquiriesIndex.url({ query: { tab: 'sent' } })}
                    counterpartLabel={(name) =>
                        t('dashboard.inquiries.sent.to', { name })
                    }
                    emptyTitle={t('dashboard.inquiries.sent.empty')}
                />
            </SectionCard>
        </section>
    );
}
