import { CloudRain, ExternalLink, Play } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useInView } from '@/hooks/useInView';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { youTubeLink, youTubePlayer } from '@/lib/youtube';
import type { StorySectionData } from '@/types/home';
import { HomeImage } from './HomeImage';
import { StoryCast } from './StoryCast';

/** Plays unless an admin has given a YouTube link; source in `demo/brand-video/`. */
const BUILT_IN = '/videos/story.mp4';

const DROPS = Array.from({ length: 48 }, (_, index) => ({
    left: `${(index * 37) % 101}%`,
    animationDelay: `${(index * 53) % 90}0ms`,
}));

const canJump = ({ seekable }: HTMLVideoElement) =>
    seekable.length > 0 && seekable.end(0) > 0;

/** `php artisan serve` cannot send a part of a file, and then the film cannot jump: take all of it first. */
const wholeFilm = async (): Promise<string> => {
    const response = await fetch(BUILT_IN);

    return URL.createObjectURL(await response.blob());
};

/** A shower of about five seconds. */
function Rain() {
    return (
        <div
            aria-hidden="true"
            className="pointer-events-none absolute -inset-x-10 inset-y-0 rotate-6"
        >
            {DROPS.map((style, index) => (
                <span
                    key={index}
                    className="absolute inset-y-0 w-0.5 animate-rain opacity-0"
                    style={style}
                >
                    <span className="block h-14 rounded-full bg-linear-to-b from-transparent to-white/80" />
                </span>
            ))}
        </div>
    );
}

/** The number on the notice, as it was and as the rain leaves it. */
function WashedNumber() {
    return (
        <div aria-hidden="true" className="relative mt-4 h-14">
            <span className="block animate-wash text-xl font-bold tracking-wide text-paint-sky-deep opacity-15 sm:text-2xl">
                ০১৭০০-০০০০০০
            </span>
            {[6, 15, 23, 34, 42, 53, 61].map((left, index) => (
                <span
                    key={left}
                    className="absolute top-6 w-0.5 origin-top animate-trickle rounded-full bg-paint-sky-deep/50"
                    style={{
                        left: `${left * 0.15}rem`,
                        height: `${1 + ((index * 5) % 4) * 0.3}rem`,
                        animationDelay: `${1500 + index * 130}ms`,
                    }}
                />
            ))}
        </div>
    );
}

/**
 * The brand film on a rainy lane: the text hangs on the wall as a wet "to let" notice and the
 * people of the film stand below. Until someone presses play there is only our own picture: no
 * film is loaded and nothing is asked of YouTube.
 */
export function Story({ section }: { section: StorySectionData }) {
    const t = useT();
    const { locale } = useLocale();
    const { video } = section;
    const [ref, seen] = useInView<HTMLElement>(0.2);
    const [showers, setShowers] = useState(0);
    const [playing, setPlaying] = useState(false);
    const [time, setTime] = useState<number | null>(null);
    const player = useRef<HTMLVideoElement & HTMLIFrameElement>(null);
    const startAt = useRef(0);
    const [film, setFilm] = useState(BUILT_IN);

    // The pressed button is gone once the player is there, so keyboard focus moves into it.
    useEffect(() => {
        if (playing) {
            player.current?.focus();
        }
    }, [playing]);

    const watch = (second: number) => {
        startAt.current = second;
        setPlaying(true);

        if (player.current && video === null) {
            player.current.currentTime = second;
            void player.current.play();
            player.current.scrollIntoView({ block: 'nearest' });
        }
    };

    return (
        <section
            ref={ref}
            aria-labelledby="home-story"
            className="relative overflow-hidden bg-linear-to-b from-navy-900 to-navy-700 text-white"
        >
            {seen ? <Rain key={showers} /> : null}

            <div className="relative mx-auto grid max-w-page items-center gap-10 px-4 pt-section sm:px-6 lg:grid-cols-[2fr_3fr] lg:gap-14 lg:px-8 lg:pt-section-lg">
                <div>
                    <div className={seen ? 'animate-drop' : 'opacity-0'}>
                        <div className="relative -rotate-2 bg-paint-cream px-6 pt-8 pb-5 text-ink shadow-overlay transition-transform duration-500 ease-spring hover:rotate-0">
                            <span
                                aria-hidden="true"
                                className="absolute -top-3 -left-4 h-6 w-20 -rotate-30 bg-paint-sand/90"
                            />
                            <span
                                aria-hidden="true"
                                className="absolute -top-3 -right-4 h-6 w-20 rotate-30 bg-paint-sand/90"
                            />
                            <h2
                                id="home-story"
                                className="text-2xl font-bold text-balance text-paint-brick-deep md:text-3xl"
                            >
                                {section.title}
                            </h2>
                            <p className="mt-3 text-base md:text-lg">
                                {section.subtitle}
                            </p>
                            {seen ? <WashedNumber key={showers} /> : null}
                        </div>
                    </div>
                    <div className="mt-6 flex flex-wrap items-center gap-x-6 gap-y-1">
                        <button
                            type="button"
                            onClick={() => setShowers((count) => count + 1)}
                            className="inline-flex min-h-11 cursor-pointer items-center gap-2 text-base font-semibold underline-offset-4 hover:underline focus-visible:outline-white motion-reduce:hidden"
                        >
                            <CloudRain aria-hidden="true" className="size-5" />
                            {t('home.story.rain')}
                        </button>
                        {video === null ? null : playing ? (
                            <a
                                href={youTubeLink(video)}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex min-h-11 items-center gap-2 text-base font-semibold underline underline-offset-4 focus-visible:outline-white"
                            >
                                {t('home.story.youtube')}
                                <ExternalLink
                                    aria-hidden="true"
                                    className="size-4"
                                />
                            </a>
                        ) : (
                            <p
                                id="home-story-hint"
                                className="text-sm text-white/80"
                            >
                                {t('home.story.hint')}
                            </p>
                        )}
                    </div>
                </div>

                <div className="relative">
                    {/* Light of the screen on the wet wall. */}
                    <div
                        aria-hidden="true"
                        className="absolute -inset-10 bg-radial from-paint-glow/25 to-transparent to-70%"
                    />
                    <div className="relative aspect-video overflow-hidden rounded-sheet bg-black shadow-overlay ring-4 ring-white/15">
                        {playing && video === null ? (
                            <video
                                ref={player}
                                src={film}
                                aria-label={section.title}
                                poster={section.image?.src}
                                controls
                                autoPlay
                                playsInline
                                onLoadedMetadata={(event) => {
                                    if (canJump(event.currentTarget)) {
                                        event.currentTarget.currentTime =
                                            startAt.current;
                                    } else if (film === BUILT_IN) {
                                        void wholeFilm().then(setFilm);
                                    }
                                }}
                                onTimeUpdate={(event) =>
                                    setTime(
                                        Math.floor(
                                            event.currentTarget.currentTime,
                                        ),
                                    )
                                }
                                onEnded={() => setTime(null)}
                                className="absolute inset-0 size-full"
                            />
                        ) : playing && video !== null ? (
                            <iframe
                                ref={player}
                                src={youTubePlayer(video, locale)}
                                title={section.title}
                                allow="autoplay; encrypted-media; fullscreen; picture-in-picture"
                                referrerPolicy="strict-origin-when-cross-origin"
                                className="absolute inset-0 size-full border-0"
                            />
                        ) : (
                            <button
                                type="button"
                                aria-describedby={
                                    video === null
                                        ? undefined
                                        : 'home-story-hint'
                                }
                                onClick={() => watch(0)}
                                className="group absolute inset-0 size-full cursor-pointer rounded-sheet focus-visible:outline-4 focus-visible:-outline-offset-4 focus-visible:outline-white"
                            >
                                <HomeImage
                                    image={section.image}
                                    alt=""
                                    sizes="(min-width: 1024px) 60vw, 100vw"
                                    width={1600}
                                    height={900}
                                    className="transition-transform duration-700 group-hover:scale-105"
                                />
                                <span className="absolute inset-x-0 bottom-0 flex justify-center bg-linear-to-t from-navy-900/80 to-transparent px-4 pt-16 pb-5 sm:pb-8">
                                    <span className="relative inline-flex">
                                        {seen ? (
                                            <span
                                                aria-hidden="true"
                                                className="absolute inset-0 animate-call rounded-full bg-paint-glow opacity-0"
                                            />
                                        ) : null}
                                        <span className="relative inline-flex min-h-12 items-center gap-3 rounded-full bg-paint-glow px-6 text-lg font-bold text-ink shadow-raised transition-transform duration-300 ease-spring group-hover:scale-110">
                                            <Play
                                                aria-hidden="true"
                                                className="size-5 fill-current"
                                            />
                                            {section.button}
                                        </span>
                                    </span>
                                </span>
                            </button>
                        )}
                    </div>
                </div>
            </div>

            <div className="relative mt-6">
                <StoryCast
                    seen={seen}
                    time={time}
                    onWatch={video === null ? watch : null}
                />
            </div>
        </section>
    );
}
