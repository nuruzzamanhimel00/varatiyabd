import { useInView } from '@/hooks/useInView';
import { stagger } from '@/lib/motion';
import { cn } from '@/lib/utils';
import type { ItemsSectionData } from '@/types/home';
import { homeIcon } from './homeIcons';

/** Why VaratiyaBD: heading on the left, plain reasons on the right. */
export function Reasons({ section }: { section: ItemsSectionData }) {
    const [ref, seen] = useInView<HTMLUListElement>();

    return (
        <section
            aria-labelledby="home-why"
            className="mx-auto grid max-w-page gap-8 px-4 py-section sm:px-6 lg:grid-cols-[1fr_2fr] lg:gap-16 lg:px-8 lg:py-section-lg"
        >
            <div>
                <h2
                    id="home-why"
                    className="text-2xl font-bold text-ink md:text-3xl"
                >
                    {section.title}
                </h2>
                <p className="mt-2 text-base text-ink-muted md:text-lg">
                    {section.subtitle}
                </p>
            </div>
            <ul ref={ref} className="grid gap-x-10 gap-y-8 sm:grid-cols-2">
                {section.items.map((item, index) => {
                    const Icon = homeIcon(item.icon);

                    return (
                        <li key={index} className="group flex gap-4">
                            <Icon
                                aria-hidden="true"
                                className={cn(
                                    'mt-0.5 size-8 shrink-0 text-brand-600 transition-transform duration-300 ease-spring group-hover:scale-125 group-hover:-rotate-6',
                                    seen && 'animate-nudge',
                                )}
                                style={{ animationDelay: stagger(index, 180) }}
                                strokeWidth={1.75}
                            />
                            <div>
                                <h3 className="text-lg leading-snug font-semibold text-ink">
                                    {item.title}
                                </h3>
                                <p className="mt-1 text-base text-ink-muted">
                                    {item.body}
                                </p>
                            </div>
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}
