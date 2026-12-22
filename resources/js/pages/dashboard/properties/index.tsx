import { router, usePage } from '@inertiajs/react';
import { Building2, ExternalLink, Pencil, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { PageTitle } from '@/components/PageTitle';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { Skeleton } from '@/components/ui/Skeleton';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { DashboardLayout } from '@/layouts';
import { formatDate, formatNumber, formatTaka } from '@/lib/format';
import { localizedHref } from '@/lib/locale';
import { cn } from '@/lib/utils';
import {
    create,
    destroy,
    edit,
    index,
    markRented,
    markUnavailable,
    reactivate,
    renew,
    submit,
} from '@/routes/seller/properties';
import type {
    ListingStatus,
    SellerPropertyIndexProps,
    SellerPropertyRow,
} from '@/types/seller-property';

type PendingAction = {
    row: SellerPropertyRow;
    kind: 'markRented' | 'markUnavailable' | 'destroy';
};

const ACTION_ROUTES = {
    submit,
    renew,
    reactivate,
    markRented,
    markUnavailable,
} as const;

function useNavigating(): boolean {
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        const stopStart = router.on('start', () => setBusy(true));
        const stopFinish = router.on('finish', () => setBusy(false));

        return () => {
            stopStart();
            stopFinish();
        };
    }, []);

    return busy;
}

export default function MyProperties({
    properties,
    filter,
    statuses,
    counts,
    total,
}: SellerPropertyIndexProps) {
    const t = useT();
    const { locale } = useLocale();
    const navigating = useNavigating();
    const [pending, setPending] = useState<PendingAction | null>(null);
    const [working, setWorking] = useState(false);
    const errors = Object.values(usePage().props.errors ?? {}) as string[];

    const href = (status: ListingStatus | null) =>
        status === null ? index.url() : index.url({ query: { status } });

    function run(
        kind: keyof typeof ACTION_ROUTES,
        row: SellerPropertyRow,
    ): void {
        router.post(
            localizedHref(
                ACTION_ROUTES[kind].url({ property: row.id }),
                locale,
            ),
            {},
            { preserveScroll: true },
        );
    }

    function confirm(): void {
        if (!pending) {
            return;
        }

        setWorking(true);
        const target = { property: pending.row.id };
        const onFinish = () => {
            setWorking(false);
            setPending(null);
        };

        if (pending.kind === 'destroy') {
            router.delete(localizedHref(destroy.url(target), locale), {
                preserveScroll: true,
                onFinish,
            });
        } else {
            router.post(
                localizedHref(ACTION_ROUTES[pending.kind].url(target), locale),
                {},
                { preserveScroll: true, onFinish },
            );
        }
    }

    const confirmCopy = pending
        ? {
              markRented: {
                  title: t('properties.list.confirmRentedTitle'),
                  body: t('properties.list.confirmRentedBody'),
                  label: t('properties.list.markRented'),
              },
              markUnavailable: {
                  title: t('properties.list.confirmUnavailableTitle'),
                  body: t('properties.list.confirmUnavailableBody'),
                  label: t('properties.list.markUnavailable'),
              },
              destroy: {
                  title: t('properties.list.confirmArchiveTitle', {
                      title: pending.row.title,
                  }),
                  body: t('properties.list.confirmArchiveBody'),
                  label: t('properties.list.archive'),
              },
          }[pending.kind]
        : null;

    return (
        <>
            <PageTitle title={t('properties.list.title')} />
            <div className="mx-auto max-w-5xl space-y-6">
                <header className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-bold text-ink">
                        {t('properties.list.title')}
                    </h1>
                    <ButtonLink
                        href={create.url()}
                        leadingIcon={
                            <Plus aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('properties.list.create')}
                    </ButtonLink>
                </header>

                {errors.length > 0 ? (
                    <Alert
                        tone="danger"
                        title={t('properties.list.actionFailed')}
                    >
                        <ul className="list-disc space-y-1 ps-5">
                            {errors.map((message) => (
                                <li key={message}>{message}</li>
                            ))}
                        </ul>
                    </Alert>
                ) : null}

                <nav aria-label={t('properties.list.filterLabel')}>
                    <ul className="flex flex-wrap gap-2">
                        {(
                            [null, ...statuses] as Array<ListingStatus | null>
                        ).map((status) => {
                            const active = status === filter;
                            const count =
                                status === null ? total : (counts[status] ?? 0);

                            return (
                                <li key={status ?? 'all'}>
                                    <AppLink
                                        href={href(status)}
                                        aria-current={
                                            active ? 'page' : undefined
                                        }
                                        className={cn(
                                            'inline-flex min-h-11 items-center gap-2 rounded-pill border px-4 text-sm font-medium transition-colors',
                                            active
                                                ? 'border-brand-600 bg-brand-600 text-white'
                                                : 'border-line-strong bg-surface text-ink hover:bg-surface-sunken',
                                        )}
                                    >
                                        {status === null
                                            ? t('properties.list.all')
                                            : t(`status.${status}`)}
                                        <span className="tabular-nums opacity-80">
                                            {formatNumber(count, locale)}
                                        </span>
                                    </AppLink>
                                </li>
                            );
                        })}
                    </ul>
                </nav>

                {navigating ? (
                    <div className="space-y-3" aria-busy="true">
                        <span className="sr-only">{t('common.loading')}</span>
                        {[0, 1, 2].map((key) => (
                            <Skeleton
                                key={key}
                                className="h-32 w-full rounded-card"
                            />
                        ))}
                    </div>
                ) : properties.data.length === 0 ? (
                    <EmptyState
                        icon={<Building2 />}
                        title={
                            filter === null
                                ? t('properties.list.emptyTitle')
                                : t('properties.list.emptyFilteredTitle')
                        }
                        description={
                            filter === null
                                ? t('properties.list.emptyBody')
                                : t('properties.list.emptyFilteredBody')
                        }
                        action={
                            filter === null ? (
                                <ButtonLink
                                    href={create.url()}
                                    leadingIcon={
                                        <Plus
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    }
                                >
                                    {t('properties.list.createFirst')}
                                </ButtonLink>
                            ) : (
                                <ButtonLink
                                    href={index.url()}
                                    variant="outline"
                                >
                                    {t('properties.list.showAll')}
                                </ButtonLink>
                            )
                        }
                    />
                ) : (
                    <ul className="space-y-3">
                        {properties.data.map((row) => (
                            <li key={row.id}>
                                <article className="flex flex-col gap-4 rounded-card border border-line bg-surface p-4 shadow-card sm:flex-row">
                                    <div className="aspect-4/3 w-full shrink-0 overflow-hidden rounded-control bg-surface-sunken sm:w-44">
                                        {row.cover_url ? (
                                            <img
                                                src={row.cover_url}
                                                alt=""
                                                loading="lazy"
                                                className="size-full object-cover"
                                            />
                                        ) : (
                                            <div className="flex size-full items-center justify-center text-sm text-ink-subtle">
                                                {t('property.noPhoto')}
                                            </div>
                                        )}
                                    </div>
                                    <div className="min-w-0 flex-1 space-y-2">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-semibold text-ink">
                                                {row.title}
                                            </h2>
                                            <StatusBadge status={row.status} />
                                        </div>
                                        <p className="text-base font-semibold text-brand-700">
                                            {formatTaka(
                                                row.monthly_rent,
                                                locale,
                                            )}{' '}
                                            <span className="text-sm font-normal text-ink-muted">
                                                {t('property.perMonth')}
                                            </span>
                                        </p>
                                        <p className="text-sm text-ink-muted">
                                            {[
                                                row.category_name,
                                                row.location_label,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                        {row.status === 'approved' &&
                                        row.expires_at ? (
                                            <p className="text-sm text-ink-muted">
                                                {t(
                                                    'properties.list.expiresOn',
                                                    {
                                                        date: formatDate(
                                                            row.expires_at,
                                                            locale,
                                                        ),
                                                    },
                                                )}
                                            </p>
                                        ) : null}
                                        {row.rejection_reason ? (
                                            <Alert
                                                tone="warning"
                                                title={t(
                                                    row.status === 'rejected'
                                                        ? 'properties.list.rejectedBecause'
                                                        : 'properties.list.changesBecause',
                                                )}
                                            >
                                                {row.rejection_reason}
                                            </Alert>
                                        ) : null}
                                        {row.status === 'pending' ? (
                                            <p className="text-sm text-ink-muted">
                                                {t(
                                                    'properties.list.pendingHint',
                                                )}
                                            </p>
                                        ) : null}
                                        <div className="flex flex-wrap gap-2 pt-1">
                                            {row.can.update ? (
                                                <ButtonLink
                                                    href={edit.url({
                                                        property: row.id,
                                                    })}
                                                    variant="outline"
                                                    size="sm"
                                                    leadingIcon={
                                                        <Pencil
                                                            aria-hidden="true"
                                                            className="size-4"
                                                        />
                                                    }
                                                >
                                                    {t('common.edit')}
                                                </ButtonLink>
                                            ) : null}
                                            {row.can.submit ? (
                                                <Button
                                                    size="sm"
                                                    onClick={() =>
                                                        run('submit', row)
                                                    }
                                                >
                                                    {t(
                                                        'properties.list.submit',
                                                    )}
                                                </Button>
                                            ) : null}
                                            {row.can.renew ? (
                                                <Button
                                                    size="sm"
                                                    variant="secondary"
                                                    onClick={() =>
                                                        run('renew', row)
                                                    }
                                                >
                                                    {t('properties.list.renew')}
                                                </Button>
                                            ) : null}
                                            {row.can.reactivate ? (
                                                <Button
                                                    size="sm"
                                                    variant="secondary"
                                                    onClick={() =>
                                                        run('reactivate', row)
                                                    }
                                                >
                                                    {t(
                                                        'properties.list.reactivate',
                                                    )}
                                                </Button>
                                            ) : null}
                                            {row.can.markRented ? (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setPending({
                                                            row,
                                                            kind: 'markRented',
                                                        })
                                                    }
                                                >
                                                    {t(
                                                        'properties.list.markRented',
                                                    )}
                                                </Button>
                                            ) : null}
                                            {row.can.markUnavailable ? (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setPending({
                                                            row,
                                                            kind: 'markUnavailable',
                                                        })
                                                    }
                                                >
                                                    {t(
                                                        'properties.list.markUnavailable',
                                                    )}
                                                </Button>
                                            ) : null}
                                            {row.status === 'approved' ? (
                                                <ButtonLink
                                                    href={`/properties/${row.id}`}
                                                    variant="ghost"
                                                    size="sm"
                                                    leadingIcon={
                                                        <ExternalLink
                                                            aria-hidden="true"
                                                            className="size-4"
                                                        />
                                                    }
                                                >
                                                    {t(
                                                        'properties.list.viewPublic',
                                                    )}
                                                </ButtonLink>
                                            ) : null}
                                            {row.can.delete ? (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    className="text-danger-fg"
                                                    onClick={() =>
                                                        setPending({
                                                            row,
                                                            kind: 'destroy',
                                                        })
                                                    }
                                                >
                                                    {t(
                                                        'properties.list.archive',
                                                    )}
                                                </Button>
                                            ) : null}
                                        </div>
                                    </div>
                                </article>
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination links={properties.links} />
            </div>

            <ConfirmDialog
                open={pending !== null}
                onClose={() => setPending(null)}
                onConfirm={confirm}
                loading={working}
                destructive={pending?.kind === 'destroy'}
                title={confirmCopy?.title ?? ''}
                description={confirmCopy?.body}
                confirmLabel={confirmCopy?.label}
            />
        </>
    );
}

MyProperties.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
