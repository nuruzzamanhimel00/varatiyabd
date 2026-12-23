import { router, usePage } from '@inertiajs/react';
import { CalendarClock } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { Alert } from '@/components/ui/Alert';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { Select } from '@/components/ui/Select';
import { Skeleton } from '@/components/ui/Skeleton';
import { VisitCard } from '@/components/visits/VisitCard';
import { VisitResponseDialog } from '@/components/visits/VisitResponseDialog';
import type { VisitResponseMode } from '@/components/visits/VisitResponseDialog';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import { cn } from '@/lib/utils';
import { DashboardLayout } from '@/layouts';
import {
    accept,
    acceptReschedule,
    cancel,
    complete,
    index,
} from '@/routes/visits';
import type { PageProps } from '@/types/shared';
import type {
    VisitAction,
    VisitIndexProps,
    VisitRow,
    VisitTab,
} from '@/types/visits';

type Props = PageProps<VisitIndexProps>;

/** Actions that are a single click (the others open a dialog first). */
const simpleActions = {
    accept,
    accept_reschedule: acceptReschedule,
    complete,
    cancel,
} as const;

type SimpleAction = keyof typeof simpleActions;

export default function VisitsIndex() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const {
        tab,
        status,
        statuses,
        counts,
        visits,
        window: bookingWindow,
        errors,
    } = usePage<Props & { errors: Record<string, string> }>().props;
    const [busyId, setBusyId] = useState<number | null>(null);
    const [failed, setFailed] = useState(false);
    const [cancelling, setCancelling] = useState<VisitRow | null>(null);
    const [responding, setResponding] = useState<{
        visit: VisitRow;
        mode: VisitResponseMode;
    } | null>(null);

    const tabHref = (target: VisitTab) => index.url({ query: { tab: target } });

    const changeFilter = (value: string) => {
        router.get(
            localize(
                index.url({
                    query: { tab, ...(value ? { status: value } : {}) },
                }),
            ),
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    const run = (visit: VisitRow, action: SimpleAction) => {
        setBusyId(visit.id);
        setFailed(false);
        router.post(
            localize(simpleActions[action](visit.id).url),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onError: () => setFailed(true),
                onFinish: () => {
                    setBusyId(null);
                    setCancelling(null);
                },
            },
        );
    };

    const onAction = (visit: VisitRow, action: VisitAction) => {
        if (action === 'reject' || action === 'reschedule') {
            setResponding({ visit, mode: action });
        } else if (action === 'cancel') {
            setCancelling(visit);
        } else {
            run(visit, action);
        }
    };

    const tabs: { id: VisitTab; label: string; count: number }[] = [
        {
            id: 'sent',
            label: t('visits.tabs.sent'),
            count: counts.sent,
        },
        {
            id: 'received',
            label: t('visits.tabs.received'),
            count: counts.received,
        },
    ];

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-4">
                {[0, 1, 2].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-44 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (visits.data.length === 0) {
        content = (
            <EmptyState
                icon={<CalendarClock />}
                title={
                    status
                        ? t('visits.empty.filtered')
                        : t(`visits.empty.${tab}.title`)
                }
                description={status ? undefined : t(`visits.empty.${tab}.body`)}
                action={
                    !status && tab === 'sent' ? (
                        <ButtonLink href={publicNav.properties}>
                            {t('visits.empty.action')}
                        </ButtonLink>
                    ) : undefined
                }
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-4">
                    {visits.data.map((visit) => (
                        <VisitCard
                            key={visit.id}
                            visit={visit}
                            tab={tab}
                            busy={busyId === visit.id}
                            onAction={onAction}
                        />
                    ))}
                </ul>
                <Pagination
                    links={visits.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('visits.title')} />
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('visits.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('visits.subtitle')}
                </p>
                <Alert tone="info" className="mt-4">
                    {t('visits.disclaimer')}
                </Alert>

                <nav
                    aria-label={t('visits.tabs.label')}
                    className="mt-6 flex gap-1 overflow-x-auto border-b border-line"
                >
                    {tabs.map((item) => (
                        <AppLink
                            key={item.id}
                            href={tabHref(item.id)}
                            aria-current={tab === item.id ? 'page' : undefined}
                            className={cn(
                                '-mb-px inline-flex min-h-11 shrink-0 items-center gap-2 border-b-2 px-4 text-base font-medium whitespace-nowrap transition-colors',
                                tab === item.id
                                    ? 'border-brand-600 text-brand-800'
                                    : 'border-transparent text-ink-muted hover:text-ink',
                            )}
                        >
                            {item.label}
                            <span className="rounded-pill bg-surface-sunken px-2 text-sm tabular-nums">
                                {localizeDigits(item.count, locale)}
                            </span>
                            {item.id === 'received' &&
                            counts.received_pending > 0 ? (
                                <span className="rounded-pill bg-warning-bg px-2 text-sm text-warning-fg tabular-nums">
                                    {t('visits.pendingBadge', {
                                        count: counts.received_pending,
                                    })}
                                </span>
                            ) : null}
                        </AppLink>
                    ))}
                </nav>

                <div className="mt-4 max-w-xs">
                    <label
                        htmlFor="visit-status-filter"
                        className="mb-1 block text-sm font-medium text-ink"
                    >
                        {t('visits.filter.label')}
                    </label>
                    <Select
                        id="visit-status-filter"
                        value={status ?? ''}
                        onChange={(event) => changeFilter(event.target.value)}
                    >
                        <option value="">{t('visits.filter.all')}</option>
                        {statuses.map((value) => (
                            <option key={value} value={value}>
                                {t(`visits.status.${value}`)}
                            </option>
                        ))}
                    </Select>
                </div>

                {errors.status || errors.tab || failed ? (
                    <Alert tone="danger" className="mt-4">
                        {errors.status && !failed
                            ? errors.status
                            : t(failed ? 'visits.updateError' : 'visits.error')}
                    </Alert>
                ) : null}

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>

            <ConfirmDialog
                open={cancelling !== null}
                onClose={() => setCancelling(null)}
                onConfirm={() => cancelling && run(cancelling, 'cancel')}
                title={t('visits.cancelConfirm.title')}
                description={t('visits.cancelConfirm.body')}
                confirmLabel={t('visits.cancelConfirm.confirm')}
                cancelLabel={t('visits.cancelConfirm.keep')}
                destructive
                loading={busyId !== null && cancelling !== null}
            />

            <VisitResponseDialog
                visit={responding?.visit ?? null}
                mode={responding?.mode ?? 'reject'}
                window={bookingWindow}
                onClose={() => setResponding(null)}
            />
        </>
    );
}

VisitsIndex.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
