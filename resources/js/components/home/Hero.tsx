import { ChevronLeft, ChevronRight, Pause, Play } from 'lucide-react';
import { useEffect, useState } from 'react';
import { HeroSearch } from '@/components/discovery/HeroSearch';
import { useT } from '@/hooks/useT';
import { useLocale } from '@/hooks/useLocale';
import { formatNumber } from '@/lib/format';
import { slideAt } from '@/lib/home';
import { cn } from '@/lib/utils';
import type { FilterLists } from '@/types/discovery';
import type { HeroSectionData, HomeCategory } from '@/types/home';
import { HomeImage } from './HomeImage';
import { SceneHero } from './SceneHero';

export type HeroProps = {
    section: HeroSectionData;
    categories: HomeCategory[];
    options: FilterLists;
    publicTotal: number;
};

const controlClass =
    'flex size-11 items-center justify-center rounded-full bg-brand-900/70 text-white transition-colors hover:bg-brand-900 focus-visible:outline-white';

function HeroText({
    section,
    publicTotal,
}: Pick<HeroProps, 'section' | 'publicTotal'>) {
    const t = useT();
    const { locale } = useLocale();

    return (
        <>
            <h1
                id="home-hero"
                className="max-w-2xl text-3xl leading-snug font-bold sm:text-4xl md:text-5xl md:leading-tight"
            >
                {section.title}
            </h1>
            <p className="mt-4 max-w-xl text-lg text-white md:text-xl">
                {section.subtitle}
            </p>
            {publicTotal > 0 ? (
                <p className="mt-3 text-base font-medium text-brand-200">
                    {t('home.hero.total', {
                        plural: publicTotal,
                        count: formatNumber(publicTotal, locale),
                    })}
                </p>
            ) : null}
        </>
    );
}

/** The drawn street or the photo slider, as chosen in the admin panel; the search sits below. */
export function Hero(props: HeroProps) {
    if (props.section.style === 'photos') {
        return <PhotoHero {...props} />;
    }

    return (
        <section aria-labelledby="home-hero">
            <div className="bg-brand-900 text-white">
                <div className="mx-auto grid max-w-page gap-x-8 px-4 pt-10 sm:px-6 md:pt-14 lg:grid-cols-[5fr_6fr] lg:px-8">
                    <div className="self-center pb-6 lg:pb-14">
                        <HeroText {...props} />
                    </div>
                    <div className="self-end">
                        <SceneHero
                            categories={props.categories}
                            sign={props.section.sign}
                        />
                    </div>
                </div>
                <div
                    aria-hidden="true"
                    className="h-24 border-t-4 border-paint-sand bg-brand-800 md:h-28"
                />
            </div>
            <div className="relative mx-auto -mt-16 max-w-page px-4 sm:px-6 md:-mt-20 lg:px-8">
                <HeroSearch options={props.options} />
            </div>
        </section>
    );
}

/**
 * Photo slider with the heading and the search on top; both stay put while the
 * photos change. The photo ends in a shallow roofline that the search card sits under.
 * Autoplay stops for good on pause or on choosing a slide, waits while the
 * pointer or focus is on the hero or the tab is hidden, and never starts with reduced motion.
 */
function PhotoHero({ section, options, publicTotal }: HeroProps) {
    const t = useT();
    const { slides, interval } = section;
    const [current, setCurrent] = useState(0);
    const [playing, setPlaying] = useState(false);
    const [held, setHeld] = useState(false);
    // Slides beyond the first load only once the page is up.
    const [ready, setReady] = useState(false);
    const several = slides.length > 1;

    useEffect(() => {
        setReady(true);
        setPlaying(
            !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        );
    }, []);

    useEffect(() => {
        if (!several || !playing || held) {
            return;
        }

        const timer = window.setInterval(() => {
            if (!document.hidden) {
                setCurrent((index) => slideAt(index, 1, slides.length));
            }
        }, interval * 1000);

        return () => window.clearInterval(timer);
    }, [several, playing, held, interval, slides.length]);

    const go = (index: number) => {
        setPlaying(false);
        setCurrent(index);
    };

    return (
        <section
            aria-labelledby="home-hero"
            onPointerEnter={(event) => {
                if (event.pointerType === 'mouse') {
                    setHeld(true);
                }
            }}
            onPointerLeave={() => setHeld(false)}
            onFocus={() => setHeld(true)}
            onBlur={() => setHeld(false)}
        >
            <div className="hero-roof relative isolate overflow-hidden bg-brand-900 text-white">
                <div className="absolute inset-0 -z-10">
                    {slides.map((slide, index) =>
                        index === 0 || ready ? (
                            <div
                                key={index}
                                aria-hidden={index !== current}
                                className={cn(
                                    'absolute inset-0 transition-opacity duration-1000 ease-standard',
                                    index === current
                                        ? 'opacity-100'
                                        : 'opacity-0',
                                )}
                            >
                                <HomeImage
                                    image={slide.image}
                                    alt={slide.alt}
                                    sizes="100vw"
                                    width={1600}
                                    height={900}
                                    priority={index === 0}
                                />
                            </div>
                        ) : null,
                    )}
                    <div
                        aria-hidden="true"
                        className="absolute inset-0 bg-brand-900/70 md:bg-transparent md:bg-linear-to-r md:from-brand-900/95 md:via-brand-900/75 md:to-brand-900/10"
                    />
                </div>

                <div className="mx-auto max-w-page px-4 pt-12 pb-44 sm:px-6 md:pt-20 md:pb-52 lg:px-8">
                    <HeroText section={section} publicTotal={publicTotal} />
                </div>

                {several ? (
                    <div
                        role="group"
                        aria-label={t('home.hero.controls')}
                        className="absolute right-4 bottom-28 flex items-center gap-2 sm:right-6 md:bottom-36 lg:right-8"
                    >
                        <span className="sr-only" aria-live="polite">
                            {playing
                                ? ''
                                : t('home.hero.position', {
                                      current: current + 1,
                                      total: slides.length,
                                  })}
                        </span>
                        <button
                            type="button"
                            aria-label={t('home.hero.previous')}
                            onClick={() =>
                                go(slideAt(current, -1, slides.length))
                            }
                            className={controlClass}
                        >
                            <ChevronLeft aria-hidden="true" />
                        </button>
                        <button
                            type="button"
                            aria-label={t(
                                playing ? 'home.hero.pause' : 'home.hero.play',
                            )}
                            onClick={() => setPlaying((value) => !value)}
                            className={controlClass}
                        >
                            {playing ? (
                                <Pause aria-hidden="true" className="size-5" />
                            ) : (
                                <Play aria-hidden="true" className="size-5" />
                            )}
                        </button>
                        <button
                            type="button"
                            aria-label={t('home.hero.next')}
                            onClick={() =>
                                go(slideAt(current, 1, slides.length))
                            }
                            className={controlClass}
                        >
                            <ChevronRight aria-hidden="true" />
                        </button>
                    </div>
                ) : null}
            </div>

            <div className="relative mx-auto -mt-24 max-w-page px-4 sm:px-6 md:-mt-28 lg:px-8">
                <HeroSearch options={options} />
            </div>
        </section>
    );
}
