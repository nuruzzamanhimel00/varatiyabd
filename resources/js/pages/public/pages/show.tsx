import { ChevronRight } from 'lucide-react';
import { Fragment } from 'react';
import type { ReactNode } from 'react';
import { AdSlot } from '@/components/ads/AdSlot';
import { AppLink } from '@/components/AppLink';
import { Breadcrumbs } from '@/components/discovery/Breadcrumbs';
import { Seo } from '@/components/discovery/Seo';
import { ExtraSections } from '@/components/home/ExtraSections';
import { PageBanner } from '@/components/layout/PageBanner';
import { TourRestartLink } from '@/components/tour/TourRestartLink';
import { Alert, ButtonLink } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { PublicLayout } from '@/layouts/PublicLayout';
import { publicNav } from '@/lib/nav';
import type { SeoData } from '@/types/discovery';
import type { ExtraSectionsData } from '@/types/home';

type Section = {
    heading: string;
    paragraphs: string[];
    items: string[];
    steps: string[];
};

type Faq = { question: string; answer: string };

type Props = {
    page: string;
    title: string;
    lead: string;
    sections: Section[];
    faqs: Faq[];
    draft: boolean;
    /** Set only on the admin preview: the page's state. */
    preview?: { state: string | null } | null;
    /** Home page sections that are also on this page. */
    extra: ExtraSectionsData;
    links: { slug: string; url: string }[];
    seo: SeoData;
};

/** Legal text and short utility pages carry no ads (thin or sensitive content). */
const AD_FREE_PAGES = ['terms', 'privacy', 'contact'];

/** Label key of each static page in the shared nav dictionary. */
const LABEL_KEYS: Record<string, string> = {
    about: 'nav.about',
    contact: 'nav.contact',
    help: 'nav.help',
    faq: 'nav.faq',
    'how-it-works': 'nav.howItWorks',
    safety: 'nav.safety',
    terms: 'nav.terms',
    privacy: 'nav.privacy',
};

/**
 * A static information page (about, contact, help, faq, how-it-works,
 * safety, terms, privacy). All text arrives translated from the server
 * (`lang/{bn,en}/pages.php`); this component only lays it out. States: no data
 * states needed (static); the legal pages show a "draft" notice.
 */
export default function StaticPage({
    page,
    title,
    lead,
    sections,
    faqs,
    draft,
    preview,
    extra,
    links,
    seo,
}: Props) {
    const t = useT();
    const showAds = !preview && !draft && !AD_FREE_PAGES.includes(page);
    const middleAdAfter =
        showAds && sections.length >= 4
            ? Math.floor(sections.length / 2) - 1
            : -1;

    return (
        <>
            <Seo seo={seo} />

            <div className="mx-auto max-w-page px-4 py-6 sm:px-6 lg:px-8">
                {preview ? (
                    <Alert
                        tone="info"
                        title={t('cms.preview.title')}
                        className="mb-4"
                    >
                        {t('cms.preview.body', {
                            state: t(`cms.state.${preview.state ?? 'draft'}`),
                        })}
                    </Alert>
                ) : null}

                <Breadcrumbs
                    items={[
                        { label: t('nav.home'), href: publicNav.home },
                        { label: title },
                    ]}
                />

                <PageBanner title={title} subtitle={lead} />

                <div className="mt-6 grid gap-8 lg:grid-cols-[minmax(0,1fr)_16rem] lg:items-start">
                    <article className="max-w-narrow min-w-0">
                        {page === 'help' && !preview ? (
                            <TourRestartLink className="text-base font-semibold text-brand-700" />
                        ) : null}
                        {draft ? (
                            <Alert
                                tone="warning"
                                title={t('pages.draft.title')}
                                className="mt-5"
                            >
                                {t('pages.draft.body')}
                            </Alert>
                        ) : null}

                        {sections.map((section, index) => (
                            <Fragment key={`${page}-${index}`}>
                                <section
                                    aria-labelledby={`${page}-section-${index}`}
                                    className="mt-8"
                                >
                                    <h2
                                        id={`${page}-section-${index}`}
                                        className="text-2xl leading-snug font-semibold text-ink"
                                    >
                                        {section.heading}
                                    </h2>
                                    {section.paragraphs.map((text, i) => (
                                        <p
                                            key={i}
                                            className="mt-3 text-base leading-7 text-ink"
                                        >
                                            {text}
                                        </p>
                                    ))}
                                    {section.items.length > 0 ? (
                                        <List items={section.items} />
                                    ) : null}
                                    {section.steps.length > 0 ? (
                                        <List items={section.steps} ordered />
                                    ) : null}
                                </section>
                                {index === middleAdAfter ? (
                                    <AdSlot placement="article_middle" />
                                ) : null}
                            </Fragment>
                        ))}

                        {faqs.length > 0 ? (
                            <div className="mt-8 divide-y divide-line rounded-card border border-line bg-surface">
                                {faqs.map((faq, index) => (
                                    <details
                                        key={index}
                                        className="smooth group px-4 py-1"
                                    >
                                        <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 py-2 text-base leading-7 font-semibold text-ink [&::-webkit-details-marker]:hidden">
                                            <h2 className="text-base leading-7 font-semibold">
                                                {faq.question}
                                            </h2>
                                            <ChevronRight
                                                aria-hidden="true"
                                                className="size-5 shrink-0 text-ink-subtle transition-transform duration-150 group-open:rotate-90 motion-reduce:transition-none"
                                            />
                                        </summary>
                                        <p className="pt-1 pb-3 text-base leading-7 text-ink-muted">
                                            {faq.answer}
                                        </p>
                                    </details>
                                ))}
                            </div>
                        ) : null}

                        <div className="mt-10 flex flex-wrap gap-3">
                            <ButtonLink href={publicNav.properties}>
                                {t('pages.cta.browse')}
                            </ButtonLink>
                            <ButtonLink
                                href={publicNav.safety}
                                variant="outline"
                            >
                                {t('pages.cta.safety')}
                            </ButtonLink>
                        </div>

                        {showAds ? (
                            <AdSlot placement="article_end" className="mt-10" />
                        ) : null}
                    </article>

                    <nav
                        aria-label={t('pages.related')}
                        className="rounded-card border border-line bg-surface p-4 lg:sticky lg:top-20"
                    >
                        <h2 className="text-lg font-semibold text-ink">
                            {t('pages.related')}
                        </h2>
                        <ul className="mt-2">
                            {links.map((link) => (
                                <li key={link.slug}>
                                    <AppLink
                                        href={link.url}
                                        className="inline-flex min-h-11 items-center text-base text-brand-700 underline-offset-4 hover:underline"
                                    >
                                        {t(LABEL_KEYS[link.slug] ?? 'nav.help')}
                                    </AppLink>
                                </li>
                            ))}
                        </ul>
                    </nav>
                </div>
            </div>
            <ExtraSections extra={extra} place={page} />
        </>
    );
}

function List({
    items,
    ordered = false,
}: {
    items: string[];
    ordered?: boolean;
}) {
    const Tag = ordered ? 'ol' : 'ul';

    return (
        <Tag
            className={
                ordered
                    ? 'mt-3 list-decimal space-y-2 ps-6 text-base leading-7 text-ink marker:font-semibold marker:text-brand-700'
                    : 'mt-3 list-disc space-y-2 ps-6 text-base leading-7 text-ink marker:text-brand-700'
            }
        >
            {items.map((item, index) => (
                <li key={index}>{item}</li>
            ))}
        </Tag>
    );
}

StaticPage.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
