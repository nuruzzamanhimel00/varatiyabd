import { MapPin } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { useInView } from '@/hooks/useInView';
import { formatNumber } from '@/lib/format';
import { stagger } from '@/lib/motion';
import { show as locationShow } from '@/routes/locations';
import type { PlaceTile } from '@/types/home';
import { SectionHeading } from './SectionHeading';

function PlaceLinks({ title, places }: { title: string; places: PlaceTile[] }) {
    const { locale } = useLocale();

    if (places.length === 0) {
        return null;
    }

    return (
        <div>
            <h3 className="text-lg font-semibold text-ink">{title}</h3>
            <ul className="mt-2 flex flex-wrap gap-2">
                {places.map((place) => (
                    <li key={place.slug}>
                        <AppLink
                            href={locationShow.url({
                                kind: place.kind,
                                slug: place.slug,
                            })}
                            className="inline-flex min-h-11 items-center gap-2 rounded-pill border border-line-strong bg-surface px-4 text-base text-ink hover:border-brand-600 hover:text-brand-700"
                        >
                            {place.name}
                            <span className="text-sm text-ink-muted tabular-nums">
                                {formatNumber(place.count, locale)}
                            </span>
                        </AppLink>
                    </li>
                ))}
            </ul>
        </div>
    );
}

/** Areas with the most listings (each with a photo from there), then districts and recent areas. */
export function Areas({
    title,
    subtitle,
    popular,
    recent,
    districts,
}: {
    title: string;
    subtitle: string;
    popular: PlaceTile[];
    recent: PlaceTile[];
    districts: PlaceTile[];
}) {
    const [ref, seen] = useInView<HTMLUListElement>();
    const t = useT();
    const { locale } = useLocale();

    if (popular.length === 0 && districts.length === 0) {
        return null;
    }

    return (
        <section
            aria-labelledby="home-areas"
            className="mx-auto max-w-page px-4 py-section sm:px-6 lg:px-8 lg:py-section-lg"
        >
            <SectionHeading id="home-areas" title={title} subtitle={subtitle} />
            <ul
                ref={ref}
                data-tour="areas"
                className="mt-6 grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:mt-8 lg:grid-cols-4"
            >
                {popular.map((area, index) => (
                    <li key={area.slug}>
                        <AppLink
                            href={locationShow.url({
                                kind: area.kind,
                                slug: area.slug,
                            })}
                            className="group flex items-center gap-4 rounded-card"
                        >
                            <span className="relative shrink-0">
                                <span className="relative flex size-20 items-center justify-center overflow-hidden rounded-card bg-brand-100 text-brand-700">
                                    <MapPin
                                        aria-hidden="true"
                                        className="size-7"
                                    />
                                    {area.image ? (
                                        <img
                                            src={area.image}
                                            alt=""
                                            width={160}
                                            height={160}
                                            loading="lazy"
                                            decoding="async"
                                            onError={(event) => {
                                                event.currentTarget.hidden = true;
                                            }}
                                            className="absolute inset-0 size-full object-cover"
                                        />
                                    ) : null}
                                </span>
                                {seen ? (
                                    <span
                                        aria-hidden="true"
                                        className="absolute -top-2 -right-2 flex size-8 animate-drop items-center justify-center rounded-full bg-paint-brick-deep text-white shadow-raised transition-transform duration-300 ease-spring group-hover:-translate-y-1.5"
                                        style={{
                                            animationDelay: stagger(index, 110),
                                        }}
                                    >
                                        <MapPin className="size-4" />
                                    </span>
                                ) : null}
                            </span>
                            <span className="min-w-0">
                                <span className="block text-lg leading-snug font-semibold text-ink underline-offset-4 group-hover:text-brand-700 group-hover:underline">
                                    {area.name}
                                </span>
                                {area.parent && area.parent !== area.name ? (
                                    <span className="block text-sm text-ink-muted">
                                        {area.parent}
                                    </span>
                                ) : null}
                                <span className="block text-sm font-medium text-brand-700">
                                    {t('home.areas.count', {
                                        plural: area.count,
                                        count: formatNumber(area.count, locale),
                                    })}
                                </span>
                            </span>
                        </AppLink>
                    </li>
                ))}
            </ul>
            <div className="mt-8 grid gap-6 lg:grid-cols-2 lg:gap-12">
                <PlaceLinks
                    title={t('home.areas.districts')}
                    places={districts}
                />
                <PlaceLinks title={t('home.areas.recent')} places={recent} />
            </div>
        </section>
    );
}
