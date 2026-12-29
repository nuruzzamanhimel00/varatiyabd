import { ToLetSign } from '@/components/art/ToLetSign';
import { ButtonLink } from '@/components/ui';
import { useInView } from '@/hooks/useInView';
import { dashboardNav } from '@/lib/nav';
import type { ButtonSectionData, HomeImageData } from '@/types/home';
import { HomeImage } from './HomeImage';

/** Invitation for owners; the button goes to the normal posting flow (login first when needed). */
export function OwnerCta({
    section,
}: {
    section: ButtonSectionData & { image: HomeImageData; sign: string };
}) {
    const [ref, seen] = useInView<HTMLDivElement>();

    return (
        <section
            aria-labelledby="home-owner"
            className="bg-brand-900 text-white"
        >
            <div className="mx-auto grid max-w-page md:grid-cols-2">
                <div className="px-4 py-section sm:px-6 lg:px-8 lg:py-section-lg">
                    <h2
                        id="home-owner"
                        className="text-2xl font-bold md:text-4xl"
                    >
                        {section.title}
                    </h2>
                    <p className="mt-4 max-w-xl text-lg text-brand-100">
                        {section.subtitle}
                    </p>
                    <ButtonLink
                        href={dashboardNav.createProperty}
                        size="lg"
                        className="mt-7 bg-white text-brand-800 hover:bg-brand-100 focus-visible:outline-white active:bg-brand-200"
                    >
                        {section.button}
                    </ButtonLink>
                </div>
                <div ref={ref} className="relative min-h-56 overflow-hidden">
                    <HomeImage
                        image={section.image}
                        alt=""
                        sizes="(min-width: 768px) 50vw, 100vw"
                        width={1600}
                        height={1200}
                    />
                    {seen ? (
                        <ToLetSign
                            text={section.sign}
                            className="absolute top-0 left-6 text-lg"
                        />
                    ) : null}
                </div>
            </div>
        </section>
    );
}
