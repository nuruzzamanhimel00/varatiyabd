import { TriangleAlert } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { PlaceStatusBadge } from '@/components/places/PlaceStatusBadge';
import { placeName } from '@/components/places/placeName';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { edit } from '@/routes/admin/places';
import type { PlaceDuplicate } from '@/types/places';

/**
 * Places that look like the one being edited: same name close by, or in the
 * same area. Shown on the admin form so the admin can compare before saving.
 */
export function DuplicateList({
    duplicates,
}: {
    duplicates: PlaceDuplicate[];
}) {
    const t = useT();
    const { locale } = useLocale();

    if (duplicates.length === 0) {
        return null;
    }

    return (
        <section
            aria-labelledby="place-duplicates-title"
            className="rounded-card border border-warning-border bg-warning-bg p-4 text-warning-fg"
        >
            <h2
                id="place-duplicates-title"
                className="flex items-center gap-2 text-lg font-semibold"
            >
                <TriangleAlert aria-hidden="true" className="size-5 shrink-0" />
                {t('places.duplicates.title', {
                    count: formatNumber(duplicates.length, locale),
                })}
            </h2>
            <p className="mt-1 text-base">{t('places.duplicates.hint')}</p>
            <ul className="mt-3 space-y-2">
                {duplicates.map((duplicate) => (
                    <li
                        key={duplicate.id}
                        className="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg bg-surface p-3 text-ink"
                    >
                        <AppLink
                            href={edit.url(duplicate.id)}
                            className="font-semibold text-brand-700 underline underline-offset-4"
                        >
                            {placeName(duplicate, locale)}
                        </AppLink>
                        <span className="text-sm text-ink-muted">
                            {t(`places.category.${duplicate.category}`)}
                            {' · '}
                            {duplicate.reason === 'nearby'
                                ? t('places.duplicates.nearby', {
                                      metres: formatNumber(
                                          duplicate.distance_m,
                                          locale,
                                      ),
                                  })
                                : t('places.duplicates.sameArea')}
                        </span>
                        <PlaceStatusBadge status={duplicate.status} />
                    </li>
                ))}
            </ul>
        </section>
    );
}
