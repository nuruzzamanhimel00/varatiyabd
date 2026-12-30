import { Play } from 'lucide-react';
import { useState } from 'react';
import { Street } from '@/components/art/Street';
import { useT } from '@/hooks/useT';
import { personAt, STORY_CAST } from '@/lib/story';
import type { StoryPerson } from '@/lib/story';
import { cn } from '@/lib/utils';

const picture = (name: StoryPerson, pose: 'look' | 'wave') =>
    `/images/home/story/${name}-${pose}.svg`;

/**
 * The people of the film on their street. Pressing one makes them turn and say what they are
 * looking for; while the film runs, the one it is about turns by themselves.
 */
export function StoryCast({
    seen,
    time,
    onWatch,
}: {
    /** The section has come into view: the street may build itself. */
    seen: boolean;
    /** Second of the film that is playing, or null. */
    time: number | null;
    /** Play the film from a second; null when it cannot jump (YouTube). */
    onWatch: ((second: number) => void) | null;
}) {
    const t = useT();
    const [pressed, setPressed] = useState<StoryPerson | null>(null);
    const inFilm = time === null ? null : personAt(time);
    const active = inFilm ?? pressed;
    const position = STORY_CAST.findIndex(({ name }) => name === active);
    const person = STORY_CAST[position];

    return (
        <div className="relative">
            <div className="mx-auto flex max-w-4xl flex-col-reverse px-4 sm:px-6">
                <ul className="relative z-10 grid grid-cols-5">
                    {STORY_CAST.map(({ name, from }, index) => (
                        <li key={name}>
                            <button
                                type="button"
                                aria-pressed={active === name}
                                onClick={() => {
                                    setPressed(name);

                                    // With the film running, a press goes straight to that person.
                                    if (time !== null) {
                                        onWatch?.(from);
                                    }
                                }}
                                className="group flex w-full cursor-pointer flex-col items-center rounded-t-sheet focus-visible:outline-white"
                            >
                                <span
                                    className={cn(
                                        'relative block w-full max-w-32',
                                        seen ? 'animate-pop' : 'opacity-0',
                                    )}
                                    style={{
                                        animationDelay: `${600 + index * 140}ms`,
                                    }}
                                >
                                    <span
                                        key={String(active === name)}
                                        className={cn(
                                            'relative block aspect-[25/48] origin-bottom transition-transform duration-300 ease-spring group-hover:-translate-y-2',
                                            active === name && 'animate-hop',
                                        )}
                                    >
                                        {(['look', 'wave'] as const).map(
                                            (pose) => (
                                                <img
                                                    key={pose}
                                                    src={picture(name, pose)}
                                                    alt=""
                                                    width={250}
                                                    height={480}
                                                    loading="lazy"
                                                    className={cn(
                                                        'absolute inset-0 size-full transition-opacity duration-150',
                                                        (pose === 'wave') ===
                                                            (active === name)
                                                            ? 'opacity-100'
                                                            : 'opacity-0',
                                                    )}
                                                />
                                            ),
                                        )}
                                    </span>
                                </span>
                                <span className="flex h-14 items-center sm:h-12">
                                    <span
                                        className={cn(
                                            'rounded-pill px-2 py-0.5 text-center text-sm leading-snug font-semibold transition-colors sm:px-3 sm:text-base',
                                            active === name
                                                ? 'bg-paint-glow text-ink'
                                                : 'text-white group-hover:bg-white/15',
                                        )}
                                    >
                                        {t(`home.story.${name}.name`)}
                                    </span>
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>

                <div className="relative z-10 mb-5 flex min-h-32 flex-col justify-end sm:min-h-24">
                    <div
                        key={active ?? 'nobody'}
                        // The film tells its own story: only a press is read out.
                        role={inFilm === null ? 'status' : undefined}
                        className={cn(
                            'relative flex flex-wrap items-center justify-center gap-x-5 gap-y-2 rounded-sheet px-5 py-3 text-center text-base sm:text-lg',
                            person
                                ? 'animate-pop bg-white text-ink shadow-raised'
                                : 'mx-auto bg-navy-900/85 text-white',
                        )}
                        style={{
                            transformOrigin: `${(position + 0.5) * 20}% 100%`,
                        }}
                    >
                        {person ? (
                            <>
                                <span
                                    aria-hidden="true"
                                    className="absolute -bottom-2 size-5 -translate-x-1/2 rotate-45 bg-white"
                                    style={{
                                        left: `${(position + 0.5) * 20}%`,
                                    }}
                                />
                                <p className="relative">
                                    {t(`home.story.${person.name}.line`)}
                                </p>
                                {onWatch && time === null ? (
                                    <button
                                        type="button"
                                        onClick={() => onWatch(person.from)}
                                        className="relative inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-pill bg-brand-600 px-4 text-base font-semibold text-white hover:bg-brand-700"
                                    >
                                        <Play
                                            aria-hidden="true"
                                            className="size-4 fill-current"
                                        />
                                        {t('home.story.watchPart')}
                                    </button>
                                ) : null}
                            </>
                        ) : (
                            <p>{t('home.story.press')}</p>
                        )}
                    </div>
                </div>
            </div>

            <div
                aria-hidden="true"
                className="absolute inset-x-0 bottom-0 h-[26rem] overflow-hidden"
            >
                {seen ? (
                    <Street className="absolute inset-x-0 bottom-14 mx-auto max-w-page px-4 opacity-35 sm:bottom-12" />
                ) : null}
                <div className="absolute inset-x-0 bottom-0 h-14 bg-navy-800 sm:h-12" />
            </div>
        </div>
    );
}
