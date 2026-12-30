import type { ReactNode } from 'react';
import { Fragment } from 'react';
import { AdSlot, AdSlotListItem } from '@/components/ads/AdSlot';
import { Seo } from '@/components/discovery/Seo';
import { Approval } from '@/components/home/Approval';
import { Areas } from '@/components/home/Areas';
import { Budget } from '@/components/home/Budget';
import { Categories } from '@/components/home/Categories';
import { Counters } from '@/components/home/Counters';
import { Faq } from '@/components/home/Faq';
import { Hero } from '@/components/home/Hero';
import { HowItWorks } from '@/components/home/HowItWorks';
import { Listings } from '@/components/home/Listings';
import { MapSection } from '@/components/home/MapSection';
import { OwnerCta } from '@/components/home/OwnerCta';
import { Reasons } from '@/components/home/Reasons';
import { Story } from '@/components/home/Story';
import { Visit } from '@/components/home/Visit';
import { PublicLayout } from '@/layouts/PublicLayout';
import { withoutFeatured } from '@/lib/home';
import type { HomePageProps, HomeSection } from '@/types/home';

/**
 * The home page. The server sends the sections in the admin's order (`/admin/homepage`), with
 * their text and pictures; listings, categories, areas and counts are live data.
 */
export default function Home({ sections, seo, ...data }: HomePageProps) {
    const latest = withoutFeatured(
        data.latest,
        data.featured,
        data.latestLimit,
    );

    const render = (section: HomeSection): ReactNode => {
        switch (section.key) {
            case 'hero':
                return (
                    <Hero
                        section={section}
                        categories={data.categories}
                        options={data.options}
                        publicTotal={data.publicTotal}
                    />
                );
            case 'story':
                return <Story section={section} />;
            case 'stats':
                return <Counters section={section} counters={data.counters} />;
            case 'budget':
                return data.budget ? (
                    <Budget section={section} figures={data.budget} />
                ) : null;
            case 'visit':
                return <Visit section={section} />;
            case 'approval':
                return <Approval section={section} />;
            case 'categories':
                return (
                    <Categories
                        section={section}
                        categories={data.categories}
                    />
                );
            case 'featured':
                return data.featured.length > 0 ? (
                    <Listings
                        id="home-featured"
                        title={section.title}
                        subtitle={section.subtitle}
                        properties={data.featured}
                        className="border-y border-line bg-surface"
                    />
                ) : null;
            case 'map':
                return <MapSection section={section} />;
            case 'latest':
                // Nothing new beyond the featured ones: no need to say "no listings".
                return latest.length === 0 &&
                    data.featured.length > 0 ? null : (
                    <Listings
                        id="home-latest"
                        title={section.title}
                        subtitle={section.subtitle}
                        properties={latest}
                        between={
                            <AdSlotListItem placement="home_between_listings" />
                        }
                    />
                );
            case 'areas':
                return (
                    <Areas
                        title={section.title}
                        subtitle={section.subtitle}
                        popular={data.popularAreas}
                        recent={data.recentAreas}
                        districts={data.popularDistricts}
                    />
                );
            case 'how':
                return <HowItWorks section={section} />;
            case 'why':
                return <Reasons section={section} />;
            case 'owner':
                return <OwnerCta section={section} />;
            case 'faq':
                return <Faq section={section} />;
        }
    };

    return (
        <>
            <Seo seo={seo} />
            {sections.map((section) => (
                <Fragment key={section.key}>
                    {render(section)}
                    {section.key === 'hero' || section.key === 'categories' ? (
                        <div className="mx-auto max-w-page px-4 sm:px-6 lg:px-8">
                            <AdSlot
                                placement={
                                    section.key === 'hero'
                                        ? 'home_after_hero'
                                        : 'home_after_categories'
                                }
                            />
                        </div>
                    ) : null}
                </Fragment>
            ))}
        </>
    );
}

Home.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
