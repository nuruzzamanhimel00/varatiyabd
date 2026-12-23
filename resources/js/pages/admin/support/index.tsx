import { router, usePage } from '@inertiajs/react';
import { LifeBuoy, Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import {
    TicketPriorityBadge,
    TicketStatusBadge,
} from '@/components/support/badges';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { Input } from '@/components/ui/Input';
import { Pagination } from '@/components/ui/Pagination';
import { Select } from '@/components/ui/Select';
import { Skeleton } from '@/components/ui/Skeleton';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatRelativeTime, localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminLayout } from '@/layouts';
import { index, show } from '@/routes/admin/support';
import type { PageProps } from '@/types/shared';
import type {
    AdminOption,
    AdminTicketFilters,
    AdminTicketRow,
    PaginatedData,
    TicketCategory,
    TicketPriority,
    TicketStatus,
} from '@/types/support';

type Props = PageProps<{
    tickets: PaginatedData<AdminTicketRow>;
    filters: AdminTicketFilters;
    counts: Record<TicketStatus, number>;
    statuses: TicketStatus[];
    priorities: TicketPriority[];
    categories: TicketCategory[];
    admins: AdminOption[];
}>;

type Query = Record<string, string>;

export default function AdminSupportIndex() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const {
        tickets,
        filters,
        counts,
        statuses,
        priorities,
        categories,
        admins,
    } = usePage<Props>().props;
    const [search, setSearch] = useState(filters.q);

    const current = (): Query => {
        const query: Query = {};

        if (filters.status !== 'all') {
            query.status = filters.status;
        }

        if (filters.priority) {
            query.priority = filters.priority;
        }

        if (filters.category) {
            query.category = filters.category;
        }

        if (filters.assignee) {
            query.assignee = filters.assignee;
        }

        if (filters.q) {
            query.q = filters.q;
        }

        return query;
    };

    const change = (name: keyof Query, value: string) => {
        const query = current();

        if (value === '') {
            delete query[name];
        } else {
            query[name] = value;
        }

        router.get(
            localize(index.url({ query })),
            {},
            {
                preserveScroll: true,
                preserveState: true,
            },
        );
    };

    const submitSearch = (event: FormEvent) => {
        event.preventDefault();
        change('q', search.trim());
    };

    const tabs: { id: TicketStatus | 'all'; label: string; count?: number }[] =
        [
            { id: 'all', label: t('support.filter.all') },
            ...statuses.map((status) => ({
                id: status,
                label: t(`support.status.${status}`),
                count: counts[status],
            })),
        ];

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-3">
                {[0, 1, 2, 3].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-24 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (tickets.data.length === 0) {
        content = (
            <EmptyState
                icon={<LifeBuoy />}
                title={t('support.admin.empty.title')}
                description={t('support.admin.empty.body')}
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {tickets.data.map((ticket) => (
                        <li
                            key={ticket.id}
                            className="flex flex-col gap-3 rounded-card border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div className="min-w-0 space-y-1">
                                <p className="text-sm font-medium text-ink-muted">
                                    {localizeDigits(ticket.number, locale)} ·{' '}
                                    {t(`support.category.${ticket.category}`)}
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
                                    {ticket.user_name}
                                    {' · '}
                                    {ticket.assignee_name
                                        ? t('support.admin.assignedTo', {
                                              name: ticket.assignee_name,
                                          })
                                        : t('support.admin.unassigned')}
                                    {ticket.last_reply_at
                                        ? ` · ${formatRelativeTime(ticket.last_reply_at, locale)}`
                                        : ''}
                                </p>
                            </div>
                            <div className="flex shrink-0 flex-wrap items-center gap-2">
                                <TicketPriorityBadge
                                    priority={ticket.priority}
                                />
                                <TicketStatusBadge status={ticket.status} />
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
            <PageTitle title={t('support.admin.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('support.admin.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('support.admin.subtitle')}
                </p>

                <nav
                    aria-label={t('support.filter.label')}
                    className="mt-6 flex flex-wrap gap-1 border-b border-line"
                >
                    {tabs.map((tab) => {
                        const query = current();

                        delete query.status;

                        if (tab.id !== 'all') {
                            query.status = tab.id;
                        }

                        return (
                            <AppLink
                                key={tab.id}
                                href={index.url({ query })}
                                aria-current={
                                    filters.status === tab.id
                                        ? 'page'
                                        : undefined
                                }
                                className={cn(
                                    '-mb-px inline-flex min-h-11 items-center gap-2 border-b-2 px-4 text-base font-medium transition-colors',
                                    filters.status === tab.id
                                        ? 'border-brand-600 text-brand-800'
                                        : 'border-transparent text-ink-muted hover:text-ink',
                                )}
                            >
                                {tab.label}
                                {tab.count !== undefined ? (
                                    <span className="rounded-pill bg-surface-sunken px-2 text-sm tabular-nums">
                                        {localizeDigits(tab.count, locale)}
                                    </span>
                                ) : null}
                            </AppLink>
                        );
                    })}
                </nav>

                <form
                    role="search"
                    onSubmit={submitSearch}
                    className="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end"
                >
                    <div className="flex-1">
                        <label
                            htmlFor="ticket-search"
                            className="mb-1 block text-sm font-medium text-ink"
                        >
                            {t('support.admin.search')}
                        </label>
                        <Input
                            id="ticket-search"
                            type="search"
                            name="q"
                            maxLength={100}
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            leadingIcon={<Search />}
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        {t('common.search')}
                    </Button>
                </form>

                <div className="mt-4 grid gap-3 sm:grid-cols-3">
                    <div>
                        <label
                            htmlFor="filter-priority"
                            className="mb-1 block text-sm font-medium text-ink"
                        >
                            {t('support.admin.filter.priority')}
                        </label>
                        <Select
                            id="filter-priority"
                            value={filters.priority ?? ''}
                            onChange={(event) =>
                                change('priority', event.target.value)
                            }
                        >
                            <option value="">
                                {t('support.admin.filter.any')}
                            </option>
                            {priorities.map((priority) => (
                                <option key={priority} value={priority}>
                                    {t(`support.priority.${priority}`)}
                                </option>
                            ))}
                        </Select>
                    </div>
                    <div>
                        <label
                            htmlFor="filter-category"
                            className="mb-1 block text-sm font-medium text-ink"
                        >
                            {t('support.admin.filter.category')}
                        </label>
                        <Select
                            id="filter-category"
                            value={filters.category ?? ''}
                            onChange={(event) =>
                                change('category', event.target.value)
                            }
                        >
                            <option value="">
                                {t('support.admin.filter.any')}
                            </option>
                            {categories.map((category) => (
                                <option key={category} value={category}>
                                    {t(`support.category.${category}`)}
                                </option>
                            ))}
                        </Select>
                    </div>
                    <div>
                        <label
                            htmlFor="filter-assignee"
                            className="mb-1 block text-sm font-medium text-ink"
                        >
                            {t('support.admin.filter.assignee')}
                        </label>
                        <Select
                            id="filter-assignee"
                            value={filters.assignee ?? ''}
                            onChange={(event) =>
                                change('assignee', event.target.value)
                            }
                        >
                            <option value="">
                                {t('support.admin.filter.any')}
                            </option>
                            <option value="me">
                                {t('support.admin.filter.me')}
                            </option>
                            <option value="none">
                                {t('support.admin.unassigned')}
                            </option>
                            {admins.map((admin) => (
                                <option key={admin.id} value={String(admin.id)}>
                                    {admin.name}
                                </option>
                            ))}
                        </Select>
                    </div>
                </div>

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>
        </>
    );
}

AdminSupportIndex.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
