import { router, usePage } from '@inertiajs/react';
import { MessageSquare } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { InquiryCard } from '@/components/engagement/InquiryCard';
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
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import { cn } from '@/lib/utils';
import { DashboardLayout } from '@/layouts';
import { index, update } from '@/routes/inquiries';
import type {
    InquiryCounts,
    InquiryRow,
    InquiryStatus,
    InquiryTab,
    PaginatedData,
} from '@/types/engagement';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    tab: InquiryTab;
    status: InquiryStatus | null;
    statuses: InquiryStatus[];
    counts: InquiryCounts;
    inquiries: PaginatedData<InquiryRow>;
}>;

export default function InquiriesIndex() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { tab, status, statuses, counts, inquiries, errors } = usePage<
        Props & { errors: Record<string, string> }
    >().props;
    const [savingId, setSavingId] = useState<number | null>(null);
    const [closing, setClosing] = useState<InquiryRow | null>(null);
    const [updateFailed, setUpdateFailed] = useState(false);

    const tabHref = (target: InquiryTab) =>
        index.url({ query: { tab: target } });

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

    const patchStatus = (inquiry: InquiryRow, next: InquiryStatus) => {
        setSavingId(inquiry.id);
        setUpdateFailed(false);
        router.patch(
            localize(update(inquiry.id).url),
            { status: next },
            {
                preserveScroll: true,
                preserveState: true,
                onError: () => setUpdateFailed(true),
                onFinish: () => {
                    setSavingId(null);
                    setClosing(null);
                },
            },
        );
    };

    const tabs: { id: InquiryTab; label: string; count: number }[] = [
        {
            id: 'received',
            label: t('engagement.inquiries.tabs.received'),
            count: counts.received,
        },
        {
            id: 'sent',
            label: t('engagement.inquiries.tabs.sent'),
            count: counts.sent,
        },
    ];

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-4">
                {[0, 1, 2].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-40 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (inquiries.data.length === 0) {
        content = (
            <EmptyState
                icon={<MessageSquare />}
                title={
                    status
                        ? t('engagement.inquiries.empty.filtered')
                        : t(`engagement.inquiries.empty.${tab}.title`)
                }
                description={
                    status
                        ? undefined
                        : t(`engagement.inquiries.empty.${tab}.body`)
                }
                action={
                    !status && tab === 'sent' ? (
                        <ButtonLink href={publicNav.properties}>
                            {t('engagement.inquiries.empty.action')}
                        </ButtonLink>
                    ) : undefined
                }
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-4">
                    {inquiries.data.map((inquiry) => (
                        <InquiryCard
                            key={inquiry.id}
                            inquiry={inquiry}
                            tab={tab}
                            saving={savingId === inquiry.id}
                            onChangeStatus={patchStatus}
                            onClose={setClosing}
                        />
                    ))}
                </ul>
                <Pagination
                    links={inquiries.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('engagement.inquiries.title')} />
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('engagement.inquiries.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('engagement.inquiries.subtitle')}
                </p>

                <nav
                    aria-label={t('engagement.inquiries.tabs.label')}
                    className="mt-6 flex gap-1 border-b border-line"
                >
                    {tabs.map((item) => (
                        <AppLink
                            key={item.id}
                            href={tabHref(item.id)}
                            aria-current={tab === item.id ? 'page' : undefined}
                            className={cn(
                                '-mb-px inline-flex min-h-11 items-center gap-2 border-b-2 px-4 text-base font-medium transition-colors',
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
                            counts.received_new > 0 ? (
                                <span className="rounded-pill bg-warning-bg px-2 text-sm text-warning-fg tabular-nums">
                                    {t('engagement.inquiries.newBadge', {
                                        count: counts.received_new,
                                    })}
                                </span>
                            ) : null}
                        </AppLink>
                    ))}
                </nav>

                <div className="mt-4 max-w-xs">
                    <label
                        htmlFor="inquiry-status-filter"
                        className="mb-1 block text-sm font-medium text-ink"
                    >
                        {t('engagement.inquiries.filter.label')}
                    </label>
                    <Select
                        id="inquiry-status-filter"
                        value={status ?? ''}
                        onChange={(event) => changeFilter(event.target.value)}
                    >
                        <option value="">
                            {t('engagement.inquiries.filter.all')}
                        </option>
                        {statuses.map((value) => (
                            <option key={value} value={value}>
                                {t(`engagement.inquiry.status.${value}`)}
                            </option>
                        ))}
                    </Select>
                </div>

                {errors.status || updateFailed ? (
                    <Alert tone="danger" className="mt-4">
                        {t(
                            updateFailed
                                ? 'engagement.inquiries.updateError'
                                : 'engagement.inquiries.error',
                        )}
                    </Alert>
                ) : null}

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>

            <ConfirmDialog
                open={closing !== null}
                onClose={() => setClosing(null)}
                onConfirm={() => closing && patchStatus(closing, 'closed')}
                title={t('engagement.inquiries.closeConfirm.title')}
                description={t('engagement.inquiries.closeConfirm.body')}
                confirmLabel={t('engagement.inquiries.close')}
                destructive
                loading={savingId !== null && closing !== null}
            />
        </>
    );
}

InquiriesIndex.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
