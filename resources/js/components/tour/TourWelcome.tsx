import { usePage } from '@inertiajs/react';
import { ArrowRight, MapPin } from 'lucide-react';
import { ToLetSign } from '@/components/art/ToLetSign';
import { Button } from '@/components/ui/Button';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { tour } from '@/hooks/useTour';
import { formatTaka } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { PropertyCardData } from '@/types/property';
import { TourScreen } from './TourScreen';

const PLACES = [
    'z-10 -rotate-3',
    'mt-10 rotate-2 sm:mt-14',
    'hidden -rotate-1 lg:block lg:-mt-6 lg:ml-20',
];

/** A real listing in small, as a picture: not a link, the tour goes there later. */
function FloatingListing({
    property,
    index,
}: {
    property: PropertyCardData;
    index: number;
}) {
    const t = useT();
    const { locale } = useLocale();

    return (
        <li
            className={cn('w-36 sm:w-52', PLACES[index])}
            aria-label={property.title}
        >
            <div
                className="animate-float"
                style={{ animationDelay: `${500 + index * 180}ms` }}
            >
                <div className="overflow-hidden rounded-card bg-surface text-ink shadow-overlay transition-transform duration-300 hover:scale-105">
                    <img
                        src={property.cover_url ?? undefined}
                        alt=""
                        width={320}
                        height={200}
                        className="aspect-[8/5] w-full object-cover"
                    />
                    <div className="px-3 py-2">
                        <p className="text-base font-semibold text-brand-700 tabular-nums sm:text-lg">
                            {formatTaka(property.monthly_rent, locale)}
                            <span className="ml-1 text-sm font-medium text-ink-muted">
                                {t('property.perMonth')}
                            </span>
                        </p>
                        <p className="flex items-center gap-1 text-sm text-ink-muted">
                            <MapPin
                                aria-hidden="true"
                                className="size-4 shrink-0 text-brand-500"
                            />
                            <span className="truncate">
                                {property.location_label}
                            </span>
                        </p>
                    </div>
                </div>
            </div>
        </li>
    );
}

/** First screen of the tour. The listings in the air are the ones on the home page. */
export function TourWelcome() {
    const t = useT();
    const props = usePage().props as {
        featured?: PropertyCardData[];
        latest?: PropertyCardData[];
    };
    const listings = [...(props.featured ?? []), ...(props.latest ?? [])]
        .filter((property) => property.cover_url)
        .slice(0, 3);

    return (
        <TourScreen titleId="tour-welcome" onClose={tour.skip}>
            <div className="grid w-full items-center gap-8 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
                <div>
                    <span className="inline-block border-t-4 border-paint-sand px-3">
                        <ToLetSign text={t('tour.welcome.sign')} delay={300} />
                    </span>
                    <h2
                        id="tour-welcome"
                        tabIndex={-1}
                        className="mt-5 text-3xl font-bold focus:outline-none sm:text-5xl"
                    >
                        {t('tour.welcome.title')}
                    </h2>
                    <p className="mt-3 text-xl font-medium text-paint-glow sm:text-2xl">
                        {t('tour.welcome.subtitle')}
                    </p>
                    <p className="mt-3 max-w-xl text-base text-slate-100 sm:text-lg">
                        {t('tour.welcome.body')}
                    </p>
                    <div className="mt-6 flex flex-wrap gap-3">
                        <Button
                            size="lg"
                            onClick={tour.begin}
                            trailingIcon={
                                <ArrowRight
                                    aria-hidden="true"
                                    className="size-5 transition-transform group-hover:translate-x-1"
                                />
                            }
                            className="group bg-accent-500 text-ink hover:bg-paint-glow focus-visible:outline-white active:bg-paint-glow"
                        >
                            {t('tour.welcome.start')}
                        </Button>
                        <Button
                            size="lg"
                            variant="ghost"
                            onClick={tour.skip}
                            className="text-white hover:bg-white/15 hover:text-white focus-visible:outline-white active:bg-white/20"
                        >
                            {t('tour.welcome.skip')}
                        </Button>
                    </div>
                    <p className="mt-3 text-sm text-slate-200">
                        {t('tour.welcome.note')}
                    </p>
                </div>
                {listings.length > 0 ? (
                    <ul className="flex flex-wrap justify-center gap-4 sm:gap-6">
                        {listings.map((property, index) => (
                            <FloatingListing
                                key={property.id}
                                property={property}
                                index={index}
                            />
                        ))}
                    </ul>
                ) : null}
            </div>
        </TourScreen>
    );
}
