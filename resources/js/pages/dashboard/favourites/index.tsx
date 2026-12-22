import { router, usePage } from '@inertiajs/react';
import { EyeOff, Heart } from 'lucide-react';
import { useEffect } from 'react';
import type { ReactNode } from 'react';
import { FavouriteToggle } from '@/components/engagement/FavouriteToggle';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { PropertyCard } from '@/components/property/PropertyCard';
import { PropertyCardSkeleton } from '@/components/property/PropertyCardSkeleton';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import { DashboardLayout } from '@/layouts';
import { index, toggle } from '@/routes/favourites';
import type { FavouriteRow, PaginatedData } from '@/types/engagement';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{ favourites: PaginatedData<FavouriteRow> }>;

export default function FavouritesIndex() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { favourites } = usePage<Props>().props;

    // Removing the last card of a page leaves it empty: step back one page.
    useEffect(() => {
        if (favourites.data.length === 0 && favourites.current_page > 1) {
            router.get(
                localize(index.url({ query: { page: favourites.last_page } })),
                {},
                { replace: true },
            );
        }
    }, [
        favourites.data.length,
        favourites.current_page,
        favourites.last_page,
        localize,
    ]);

    const refresh = (saved: boolean) => {
        if (!saved) {
            router.reload({ only: ['favourites'] });
        }
    };

    const removeUnavailable = (propertyId: number) => {
        router.post(
            localize(toggle(propertyId).url),
            { favourited: false },
            { preserveScroll: true, only: ['favourites'] },
        );
    };

    let content: ReactNode;

    if (loading) {
        content = (
            <ul
                aria-hidden="true"
                className="grid gap-6 sm:grid-cols-2 xl:grid-cols-3"
            >
                {[0, 1, 2].map((item) => (
                    <li key={item}>
                        <PropertyCardSkeleton />
                    </li>
                ))}
            </ul>
        );
    } else if (favourites.data.length === 0) {
        content = (
            <EmptyState
                icon={<Heart />}
                title={t('engagement.favourites.empty.title')}
                description={t('engagement.favourites.empty.body')}
                action={
                    <ButtonLink href={publicNav.properties}>
                        {t('engagement.favourites.empty.action')}
                    </ButtonLink>
                }
            />
        );
    } else {
        content = (
            <>
                <ul className="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    {favourites.data.map((favourite) => (
                        <li key={favourite.id}>
                            {favourite.available && favourite.property ? (
                                <PropertyCard
                                    property={favourite.property}
                                    actions={
                                        <FavouriteToggle
                                            propertyId={favourite.property_id}
                                            propertyTitle={
                                                favourite.property.title
                                            }
                                            initialFavourited
                                            onChange={refresh}
                                        />
                                    }
                                />
                            ) : (
                                <Card className="flex h-full flex-col items-center justify-center gap-3 border-dashed p-6 text-center">
                                    <span
                                        aria-hidden="true"
                                        className="flex size-12 items-center justify-center rounded-full bg-surface-sunken text-ink-muted"
                                    >
                                        <EyeOff className="size-6" />
                                    </span>
                                    <h3 className="text-lg font-semibold text-ink">
                                        {t(
                                            'engagement.favourites.unavailable.title',
                                        )}
                                    </h3>
                                    <p className="text-base text-ink-muted">
                                        {t(
                                            'engagement.favourites.unavailable.body',
                                        )}
                                    </p>
                                    {favourite.saved_at ? (
                                        <p className="text-sm text-ink-subtle">
                                            {t('engagement.favourites.saved', {
                                                date: formatDate(
                                                    favourite.saved_at,
                                                    locale,
                                                ),
                                            })}
                                        </p>
                                    ) : null}
                                    <Button
                                        variant="outline"
                                        onClick={() =>
                                            removeUnavailable(
                                                favourite.property_id,
                                            )
                                        }
                                    >
                                        {t(
                                            'engagement.favourites.unavailable.remove',
                                        )}
                                    </Button>
                                </Card>
                            )}
                        </li>
                    ))}
                </ul>
                <Pagination links={favourites.links} className="mt-8" />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('engagement.favourites.title')} />
            <div className="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('engagement.favourites.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('engagement.favourites.subtitle')}
                    {favourites.total > 0
                        ? ` ${t('engagement.favourites.count', {
                              count: favourites.total,
                          })}`
                        : ''}
                </p>
                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>
        </>
    );
}

FavouritesIndex.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
