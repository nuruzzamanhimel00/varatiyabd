import { AppLink } from '@/components/AppLink';
import { Key } from '@/components/art/Key';
import { useInView } from '@/hooks/useInView';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import { cn } from '@/lib/utils';
import type { HomeItem, ItemsSectionData } from '@/types/home';
import { SectionHeading } from './SectionHeading';

const GROUPS = ['seeker', 'owner'] as const;

/** One step; its number fills and the line to the next step is drawn as it is scrolled to. */
function Step({ item, number }: { item: HomeItem; number: string }) {
    const [ref, seen] = useInView<HTMLLIElement>(0.9);

    return (
        <li ref={ref} className="relative flex gap-4 pb-6">
            <span
                aria-hidden="true"
                className="absolute top-10 bottom-0 left-5 w-0.5 -translate-x-1/2 bg-brand-200"
            >
                <span
                    className={cn(
                        'block size-full origin-top bg-brand-600 transition-transform delay-200 duration-700 ease-standard',
                        !seen && 'scale-y-0',
                    )}
                />
            </span>
            <span
                aria-hidden="true"
                className={cn(
                    'flex size-10 shrink-0 items-center justify-center rounded-full text-lg font-bold transition-colors duration-300',
                    seen
                        ? 'bg-brand-600 text-white'
                        : 'bg-brand-100 text-brand-800',
                )}
            >
                {number}
            </span>
            <div className="pt-1">
                <h4 className="text-lg leading-snug font-semibold text-ink">
                    {item.title}
                </h4>
                <p className="mt-1 text-base text-ink-muted">{item.body}</p>
            </div>
        </li>
    );
}

/** The end of the road: the key drops in once the last line is drawn. */
function Arrival() {
    const [ref, seen] = useInView<HTMLLIElement>(0.9);

    return (
        <li ref={ref} aria-hidden="true" className="h-10 pl-1">
            {seen ? (
                <span
                    className="block w-20 animate-drop"
                    style={{ animationDelay: '700ms' }}
                >
                    <Key />
                </span>
            ) : null}
        </li>
    );
}

/** The two journeys side by side, as numbered steps joined by a line that ends at the key. */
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
                                        <Step
                                            key={index}
                                            item={item}
                                            number={formatNumber(
                                                index + 1,
                                                locale,
                                            )}
                                        />
                                    ))}
                                <Arrival />
                            </ol>
                        </div>
                    ))}
                </div>
            </div>
        </section>
    );
}
