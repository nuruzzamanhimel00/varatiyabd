import { usePage } from '@inertiajs/react';
import { LifeBuoy, Plus } from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import {
    TicketPriorityBadge,
    TicketStatusBadge,
} from '@/components/support/badges';
import { Alert } from '@/components/ui/Alert';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { Skeleton } from '@/components/ui/Skeleton';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatRelativeTime, localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { DashboardLayout } from '@/layouts';
import { create, index, show } from '@/routes/support';
import type {
    PaginatedData,
    TicketListFilters,
    TicketRow,
    TicketStatus,
} from '@/types/support';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    tickets: PaginatedData<TicketRow>;
    filters: TicketListFilters;
    statuses: TicketStatus[];
    open_count: number;
    max_open: number;
}>;

export default function SupportIndex() {
    const t = useT();
    const { locale } = useLocale();
    const loading = usePageLoading();
    const { tickets, filters, statuses, open_count, max_open } =
        usePage<Props>().props;
    const atLimit = open_count >= max_open;

    const tabs: { id: TicketStatus | 'all'; label: string }[] = [
        { id: 'all', label: t('support.filter.all') },
        ...statuses.map((status) => ({
            id: status,
            label: t(`support.status.${status}`),
        })),
    ];

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-3">
                {[0, 1, 2].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-28 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (tickets.data.length === 0) {
        content = (
            <EmptyState
                icon={<LifeBuoy />}
                title={
                    filters.status === 'all'
                        ? t('support.empty.title')
                        : t('support.empty.filtered')
                }
                description={
                    filters.status === 'all'
                        ? t('support.empty.body')
                        : undefined
                }
                action={
                    filters.status === 'all' && !atLimit ? (
                        <ButtonLink href={create.url()}>
                            {t('support.empty.action')}
                        </ButtonLink>
                    ) : undefined
                }
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {tickets.data.map((ticket) => (
                        <li
                            key={ticket.id}
                            className="rounded-card border border-line bg-surface p-4 shadow-card transition-shadow hover:shadow-raised"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="min-w-0 space-y-1">
                                    <p className="text-sm font-medium text-ink-muted">
                                        {localizeDigits(ticket.number, locale)}
                                    </p>
                                    <h2 className="text-lg font-semibold text-ink">
                                        <AppLink
                                            href={show.url(ticket.id)}
                                            className="break-words hover:underline"
                                        >
                                            {ticket.subject}
                                        </AppLink>
                                    </h2>
                                    <p className="text-sm text-ink-muted">
                                        {t(
                                            `support.category.${ticket.category}`,
                                        )}
                                        {ticket.last_reply_at
                                            ? ` · ${t('support.updated', {
                                                  when: formatRelativeTime(
                                                      ticket.last_reply_at,
                                                      locale,
                                                  ),
                                              })}`
                                            : ''}
                                    </p>
                                </div>
                                <div className="flex shrink-0 flex-wrap items-center gap-2">
                                    <TicketPriorityBadge
                                        priority={ticket.priority}
                                    />
                                    <TicketStatusBadge status={ticket.status} />
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
                <Pagination
                    links={tickets.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('support.list.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                            {t('support.list.title')}
                        </h1>
                        <p className="mt-1 text-base text-ink-muted">
                            {t('support.list.subtitle')}
                        </p>
                    </div>
                    {atLimit ? (
                        <span
                            aria-disabled="true"
                            className="inline-flex min-h-11 items-center gap-2 rounded-pill bg-brand-600 px-5 text-base font-semibold text-white opacity-60"
                        >
                            <Plus aria-hidden="true" className="size-5" />
                            {t('support.list.new')}
                        </span>
                    ) : (
                        <ButtonLink
                            href={create.url()}
                            leadingIcon={
                                <Plus aria-hidden="true" className="size-5" />
                            }
                        >
                            {t('support.list.new')}
                        </ButtonLink>
                    )}
                </div>

                {atLimit ? (
                    <Alert tone="warning" className="mt-4">
                        {t('support.list.limit', { max: max_open })}
                    </Alert>
                ) : null}

                <nav
                    aria-label={t('support.filter.label')}
                    className="mt-6 flex flex-wrap gap-1 border-b border-line"
                >
                    {tabs.map((tab) => (
                        <AppLink
                            key={tab.id}
                            href={index.url({
                                query:
                                    tab.id === 'all' ? {} : { status: tab.id },
                            })}
                            aria-current={
                                filters.status === tab.id ? 'page' : undefined
                            }
                            className={cn(
                                '-mb-px inline-flex min-h-11 items-center border-b-2 px-4 text-base font-medium transition-colors',
                                filters.status === tab.id
                                    ? 'border-brand-600 text-brand-800'
                                    : 'border-transparent text-ink-muted hover:text-ink',
                            )}
                        >
                            {tab.label}
                        </AppLink>
                    ))}
                </nav>

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>
        </>
    );
}

SupportIndex.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
