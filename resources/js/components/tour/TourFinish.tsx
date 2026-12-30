import { Check } from 'lucide-react';
import { useEffect } from 'react';
import type { CSSProperties } from 'react';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { useT } from '@/hooks/useT';
import { tour, useTour } from '@/hooks/useTour';
import { dashboardNav, publicNav } from '@/lib/nav';
import { chaptersOf } from '@/lib/tour';
import { TourLane } from './TourLane';
import { TourScreen } from './TourScreen';

const PAPER = [
    'bg-paint-glow',
    'bg-paint-rose',
    'bg-brand-400',
    'bg-paint-cream',
    'bg-paint-sky',
];

/** Scraps of paper thrown up once from behind the stamp. */
function Confetti() {
    return (
        <span aria-hidden="true" className="absolute top-1/2 left-1/2 -z-10">
            {Array.from({ length: 28 }, (_, index) => {
                const angle = (index / 28) * Math.PI * 2;
                const reach = 7 + ((index * 5) % 9);

                return (
                    <span
                        key={index}
                        className={`absolute h-3 w-2 animate-confetti rounded-xs opacity-0 ${PAPER[index % PAPER.length]}`}
                        style={
                            {
                                '--x': `${Math.cos(angle) * reach}rem`,
                                '--y': `${Math.sin(angle) * reach * 0.7}rem`,
                                '--turn': `${(index % 2 ? 1 : -1) * (200 + index * 20)}deg`,
                            } as CSSProperties
                        }
                    />
                );
            })}
        </span>
    );
}

/** Last screen: the whole lane is lit. Reaching it is what counts as finishing the tour. */
export function TourFinish() {
    const t = useT();
    const { stops } = useTour();
    const total = chaptersOf(stops).length;

    useEffect(() => tour.complete(), []);

    return (
        <TourScreen titleId="tour-finish" onClose={tour.close}>
            <div className="mx-auto max-w-2xl text-center">
                <span className="relative isolate mx-auto flex size-24 items-center justify-center">
                    <Confetti />
                    <span className="flex size-24 animate-stamp items-center justify-center rounded-full border-4 border-white bg-brand-600 shadow-overlay">
                        <Check
                            aria-hidden="true"
                            className="size-12"
                            strokeWidth={3}
                        />
                    </span>
                </span>
                <h2
                    id="tour-finish"
                    tabIndex={-1}
                    className="mt-6 text-3xl font-bold focus:outline-none sm:text-4xl"
                >
                    {t('tour.finish.title')}
                </h2>
                <p className="mt-3 text-base text-slate-100 sm:text-lg">
                    {t('tour.finish.body')}
                </p>
                <TourLane
                    current={total + 1}
                    total={total}
                    className="mx-auto mt-6 max-w-sm"
                />
                <div className="mt-7 flex flex-wrap justify-center gap-3">
                    <Button
                        size="lg"
                        onClick={tour.close}
                        className="bg-accent-500 text-ink hover:bg-paint-glow focus-visible:outline-white active:bg-paint-glow"
                    >
                        {t('tour.finish.close')}
                    </Button>
                    <ButtonLink
                        size="lg"
                        variant="outline"
                        href={publicNav.properties}
                        onClick={tour.close}
                        className="focus-visible:outline-white"
                    >
                        {t('tour.finish.browse')}
                    </ButtonLink>
                    <ButtonLink
                        size="lg"
                        variant="outline"
                        href={dashboardNav.createProperty}
                        onClick={tour.close}
                        className="focus-visible:outline-white"
                    >
                        {t('tour.finish.publish')}
                    </ButtonLink>
                </div>
            </div>
        </TourScreen>
    );
}
