import { router, usePage } from '@inertiajs/react';
import { Inbox, Paperclip, Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { ContactStatusBadge } from '@/components/support/badges';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { Input } from '@/components/ui/Input';
import { Pagination } from '@/components/ui/Pagination';
import { Skeleton } from '@/components/ui/Skeleton';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatRelativeTime, localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminLayout } from '@/layouts';
import { index, show } from '@/routes/admin/contact-messages';
import type { PageProps } from '@/types/shared';
import type {
    ContactMessageRow,
    ContactMessageStatus,
    PaginatedData,
} from '@/types/support';

type Props = PageProps<{
    messages: PaginatedData<ContactMessageRow>;
    filters: { status: ContactMessageStatus | 'all'; q: string };
    counts: Record<ContactMessageStatus, number>;
    statuses: ContactMessageStatus[];
}>;

export default function ContactMessagesIndex() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { messages, filters, counts, statuses } = usePage<Props>().props;
    const [search, setSearch] = useState(filters.q);

    const submitSearch = (event: FormEvent) => {
        event.preventDefault();

        const query: Record<string, string> = {};

        if (filters.status !== 'all') {
            query.status = filters.status;
        }

        if (search.trim() !== '') {
            query.q = search.trim();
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

    const tabs: {
        id: ContactMessageStatus | 'all';
        label: string;
        count?: number;
    }[] = [
        { id: 'all', label: t('support.filter.all') },
        ...statuses.map((status) => ({
            id: status,
            label: t(`support.contactStatus.${status}`),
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
    } else if (messages.data.length === 0) {
        content = (
            <EmptyState
                icon={<Inbox />}
                title={t('support.contactAdmin.empty.title')}
                description={t('support.contactAdmin.empty.body')}
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {messages.data.map((message) => (
                        <li
                            key={message.id}
                            className="flex flex-col gap-3 rounded-card border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div className="min-w-0 space-y-1">
                                <h2
                                    className={cn(
                                        'text-lg text-ink',
                                        message.status === 'new'
                                            ? 'font-bold'
                                            : 'font-semibold',
                                    )}
                                >
                                    <AppLink
                                        href={show.url(message.id)}
                                        className="break-words hover:underline"
                                    >
                                        {message.subject}
                                    </AppLink>
                                </h2>
                                <p className="text-sm break-words text-ink-muted">
                                    {message.excerpt}
                                </p>
                                <p className="flex flex-wrap items-center gap-x-2 text-sm text-ink-subtle">
                                    <span>{message.name}</span>
                                    <span className="break-all">
                                        {message.email}
                                    </span>
                                    {message.created_at ? (
                                        <span>
                                            {formatRelativeTime(
                                                message.created_at,
                                                locale,
                                            )}
                                        </span>
                                    ) : null}
                                    {message.has_attachment ? (
                                        <span className="inline-flex items-center gap-1">
                                            <Paperclip
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                            {t(
                                                'support.contactAdmin.hasAttachment',
                                            )}
                                        </span>
                                    ) : null}
                                </p>
                            </div>
                            <ContactStatusBadge status={message.status} />
                        </li>
                    ))}
                </ul>
                <Pagination
                    links={messages.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('support.contactAdmin.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('support.contactAdmin.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('support.contactAdmin.subtitle')}
                </p>

                <nav
                    aria-label={t('support.filter.label')}
                    className="mt-6 flex flex-wrap gap-1 border-b border-line"
                >
                    {tabs.map((tab) => (
                        <AppLink
                            key={tab.id}
                            href={index.url({
                                query: {
                                    ...(tab.id === 'all'
                                        ? {}
                                        : { status: tab.id }),
                                    ...(filters.q ? { q: filters.q } : {}),
                                },
                            })}
                            aria-current={
                                filters.status === tab.id ? 'page' : undefined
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
                    ))}
                </nav>

                <form
                    role="search"
                    onSubmit={submitSearch}
                    className="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end"
                >
                    <div className="flex-1">
                        <label
                            htmlFor="contact-search"
                            className="mb-1 block text-sm font-medium text-ink"
                        >
                            {t('support.contactAdmin.search')}
                        </label>
                        <Input
                            id="contact-search"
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

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>
        </>
    );
}

ContactMessagesIndex.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
