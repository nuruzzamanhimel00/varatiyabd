import { AppLink } from '@/components/AppLink';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import type { ItemsSectionData } from '@/types/home';
import { SectionHeading } from './SectionHeading';

const GROUPS = ['seeker', 'owner'] as const;

/** The two journeys side by side, as numbered steps joined by a line. */
export function HowItWorks({ section }: { section: ItemsSectionData }) {
    const t = useT();
    const { locale } = useLocale();

    return (
        <section
            aria-labelledby="home-how"
            className="border-y border-line bg-surface"
        >
            <div className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8 lg:py-section-lg">
                <SectionHeading
                    id="home-how"
                    title={section.title}
                    subtitle={section.subtitle}
                    action={
                        <AppLink
                            href={publicNav.howItWorks}
                            className="inline-flex min-h-11 items-center text-base font-semibold text-brand-700 underline-offset-4 hover:underline"
                        >
                            {t('home.how.more')}
                        </AppLink>
                    }
                />
                <div className="mt-8 grid gap-10 lg:grid-cols-2 lg:gap-16">
                    {GROUPS.map((group) => (
                        <div key={group}>
                            <h3 className="text-xl font-semibold text-brand-800">
                                {t(`home.how.${group}`)}
                            </h3>
                            <ol className="mt-4">
                                {section.items
                                    .filter((item) => item.group === group)
                                    .map((item, index) => (
                                        <li
                                            key={index}
                                            className="group relative flex gap-4 pb-6 last:pb-0"
                                        >
                                            <span
                                                aria-hidden="true"
                                                className="absolute top-10 bottom-0 left-5 w-px bg-brand-300 group-last:hidden"
                                            />
                                            <span
                                                aria-hidden="true"
                                                className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-800"
                                            >
                                                {formatNumber(
                                                    index + 1,
                                                    locale,
                                                )}
                                            </span>
                                            <div className="pt-1">
                                                <h4 className="text-lg leading-snug font-semibold text-ink">
                                                    {item.title}
                                                </h4>
                                                <p className="mt-1 text-base text-ink-muted">
                                                    {item.body}
                                                </p>
                                            </div>
                                        </li>
                                    ))}
                            </ol>
                        </div>
                    ))}
                </div>
            </div>
        </section>
    );
}
