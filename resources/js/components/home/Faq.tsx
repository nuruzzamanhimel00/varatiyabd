import { ChevronDown } from 'lucide-react';
import { ButtonLink } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { publicNav } from '@/lib/nav';
import type { ItemsSectionData } from '@/types/home';

/** Questions and answers with native `<details>`: works before JavaScript loads. */
export function Faq({ section }: { section: ItemsSectionData }) {
    const t = useT();

    return (
        <section
            aria-labelledby="home-faq"
            className="mx-auto grid max-w-page gap-8 px-4 py-section sm:px-6 lg:grid-cols-[1fr_2fr] lg:gap-16 lg:px-8 lg:py-section-lg"
        >
            <div>
                <h2
                    id="home-faq"
                    className="text-2xl font-bold text-ink md:text-3xl"
                >
                    {section.title}
                </h2>
                <p className="mt-2 text-base text-ink-muted md:text-lg">
                    {section.subtitle}
                </p>
                <div className="mt-5 flex flex-wrap gap-3">
                    <ButtonLink href={publicNav.contact} variant="outline">
                        {t('nav.contact')}
                    </ButtonLink>
                    <ButtonLink href={publicNav.faq} variant="ghost">
                        {t('home.faq.all')}
                    </ButtonLink>
                </div>
            </div>
            <div className="border-t border-line">
                {section.items.map((item, index) => (
                    <details
                        key={index}
                        className="smooth group border-b border-line"
                    >
                        <summary className="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 py-3 text-lg font-semibold text-ink hover:text-brand-700 [&::-webkit-details-marker]:hidden">
                            {item.title}
                            <ChevronDown
                                aria-hidden="true"
                                className="size-5 shrink-0 text-ink-muted transition-transform group-open:rotate-180"
                            />
                        </summary>
                        <p className="max-w-2xl pb-5 text-base whitespace-pre-line text-ink-muted">
                            {item.body}
                        </p>
                    </details>
                ))}
            </div>
        </section>
    );
}
