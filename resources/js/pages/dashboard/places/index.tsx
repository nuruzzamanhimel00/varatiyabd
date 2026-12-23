import { router, usePage } from '@inertiajs/react';
import { MapPin, Plus } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PlaceStatusBadge } from '@/components/places/PlaceStatusBadge';
import { placeName } from '@/components/places/placeName';
import { PageTitle } from '@/components/PageTitle';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { Skeleton } from '@/components/ui/Skeleton';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber, formatRelativeTime } from '@/lib/format';
import { DashboardLayout } from '@/layouts';
import { create, destroy } from '@/routes/places/mine';
import type { PaginatedData, PlaceRow } from '@/types/places';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    places: PaginatedData<PlaceRow>;
    pending_count: number;
    max_pending: number;
}>;

export default function MyPlaces() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { places, pending_count, max_pending } = usePage<Props>().props;
    const [withdrawing, setWithdrawing] = useState<PlaceRow | null>(null);
    const [busy, setBusy] = useState(false);
    const atLimit = pending_count >= max_pending;

    const withdraw = () => {
        if (!withdrawing) {
            return;
        }

        setBusy(true);
        router.delete(localize(destroy.url(withdrawing.id)), {
            preserveScroll: true,
            onFinish: () => {
                setBusy(false);
                setWithdrawing(null);
            },
        });
    };

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-3">
                {[0, 1].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-24 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (places.data.length === 0) {
        content = (
            <EmptyState
                icon={<MapPin />}
                title={t('places.mine.emptyTitle')}
                description={t('places.mine.emptyBody')}
                action={
                    <ButtonLink href={create.url()}>
                        {t('places.mine.new')}
                    </ButtonLink>
                }
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {places.data.map((place) => (
                        <li
                            key={place.id}
                            className="rounded-card border border-line bg-surface p-4 shadow-card"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="min-w-0 space-y-1">
                                    <h2 className="text-lg font-semibold break-words text-ink">
                                        {placeName(place, locale)}
                                    </h2>
                                    <p className="text-sm text-ink-muted">
                                        {t(`places.category.${place.category}`)}
                                        {place.created_at
                                            ? ` · ${formatRelativeTime(place.created_at, locale)}`
                                            : ''}
                                    </p>
                                </div>
                                <PlaceStatusBadge status={place.status} />
                            </div>
                            {place.status === 'rejected' &&
                            place.rejection_reason ? (
                                <p className="mt-2 text-base text-danger-fg">
                                    {t('places.mine.rejectedBecause', {
                                        reason: place.rejection_reason,
                                    })}
                                </p>
                            ) : null}
                            {place.status === 'pending' ? (
                                <div className="mt-3">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setWithdrawing(place)}
                                    >
                                        {t('places.mine.withdraw')}
                                        <span className="sr-only">
                                            {' '}
                                            - {placeName(place, locale)}
                                        </span>
                                    </Button>
                                </div>
                            ) : null}
                        </li>
                    ))}
                </ul>
                <Pagination
                    links={places.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('places.mine.title')} />
            <div className="mx-auto max-w-3xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                            {t('places.mine.title')}
                        </h1>
                        <p className="mt-1 max-w-prose text-base text-ink-muted">
                            {t('places.mine.subtitle')}
                        </p>
                    </div>
                    {!atLimit ? (
                        <ButtonLink
                            href={create.url()}
                            leadingIcon={
                                <Plus aria-hidden="true" className="size-5" />
                            }
                        >
                            {t('places.mine.new')}
                        </ButtonLink>
                    ) : null}
                </div>

                {atLimit ? (
                    <Alert tone="warning" className="mt-4">
                        {t('places.mine.limit', {
                            max: formatNumber(max_pending, locale),
                        })}
                    </Alert>
                ) : null}

                <div aria-busy={loading} className="mt-6">
                    {content}
                </div>
            </div>

            <ConfirmDialog
                open={withdrawing !== null}
                onClose={() => setWithdrawing(null)}
                title={t('places.mine.withdrawTitle', {
                    name: withdrawing ? placeName(withdrawing, locale) : '',
                })}
                description={t('places.mine.withdrawBody')}
                confirmLabel={t('places.mine.withdraw')}
                destructive
                loading={busy}
                onConfirm={withdraw}
            />
        </>
    );
}

MyPlaces.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
