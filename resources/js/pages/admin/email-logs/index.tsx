import { router, usePage } from '@inertiajs/react';
import { CircleAlert, FileText, Mail } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { EmptyState } from '@/components/ui/EmptyState';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Pagination } from '@/components/ui/Pagination';
import { Select } from '@/components/ui/Select';
import { Skeleton } from '@/components/ui/Skeleton';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index } from '@/routes/admin/email-logs';
import { index as templatesIndex } from '@/routes/admin/email-templates';
import type { PaginatorLink } from '@/types/pagination';
import type { PageProps } from '@/types/shared';

type LogStatus = 'sent' | 'failed';

type LogRow = {
    id: number;
    recipient: string;
    type: string;
    subject: string | null;
    locale: string | null;
    status: LogStatus;
    error: string | null;
    sent_at: string | null;
    created_at: string | null;
};

type Filters = {
    status: LogStatus | 'all';
    type: string;
    q: string;
    from: string;
    to: string;
};

type Props = PageProps<{
    logs: { data: LogRow[]; links: PaginatorLink[] };
    filters: Filters;
    counts: Record<LogStatus, number>;
    statuses: LogStatus[];
    types: string[];
}>;

function formatDateTime(iso: string | null, locale: 'bn' | 'en'): string {
    if (iso === null) {
        return '';
    }

    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return new Intl.DateTimeFormat(locale === 'bn' ? 'bn-BD' : 'en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Dhaka',
    }).format(date);
}

export default function EmailLogsIndex() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { logs, filters, counts, statuses, types } = usePage<Props>().props;
    const [draft, setDraft] = useState<Filters>(filters);

    const visit = (next: Filters) => {
        const query: Record<string, string> = {};

        for (const [key, value] of Object.entries(next)) {
            if (value !== '' && !(key === 'status' && value === 'all')) {
                query[key] = value;
            }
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

    const submit = (event: FormEvent) => {
        event.preventDefault();
        visit({ ...draft, q: draft.q.trim() });
    };

    const clear = () => {
        const empty: Filters = {
            status: 'all',
            type: '',
            q: '',
            from: '',
            to: '',
        };

        setDraft(empty);
        visit(empty);
    };

    const tabs: { id: LogStatus | 'all'; label: string; count?: number }[] = [
        { id: 'all', label: t('email.logs.status.all') },
        ...statuses.map((status) => ({
            id: status,
            label: t(`email.logs.status.${status}`),
            count: counts[status],
        })),
    ];

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-3">
                {[0, 1, 2, 3].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-20 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (logs.data.length === 0) {
        content = (
            <EmptyState
                icon={<Mail />}
                title={t('email.logs.empty.title')}
                description={t('email.logs.empty.body')}
            />
        );
    } else {
        content = (
            <>
                <ul
                    aria-label={t('email.logs.listLabel')}
                    className="space-y-3"
                >
                    {logs.data.map((log) => (
                        <li
                            key={log.id}
                            className={cn(
                                'rounded-card border p-4 shadow-card',
                                log.status === 'failed'
                                    ? 'border-danger-border bg-danger-bg'
                                    : 'border-line bg-surface',
                            )}
                        >
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <p className="min-w-0 text-base font-semibold break-words text-ink">
                                    {log.subject ?? t('email.logs.noSubject')}
                                </p>
                                <Badge
                                    tone={
                                        log.status === 'failed'
                                            ? 'danger'
                                            : 'success'
                                    }
                                    icon={
                                        log.status === 'failed' ? (
                                            <CircleAlert />
                                        ) : undefined
                                    }
                                >
                                    {t(`email.logs.status.${log.status}`)}
                                </Badge>
                            </div>
                            <p className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-muted">
                                <span className="break-all">
                                    {log.recipient}
                                </span>
                                <span>{t(`email.type.${log.type}`)}</span>
                                <span>
                                    {localizeDigits(
                                        formatDateTime(
                                            log.sent_at ?? log.created_at,
                                            locale,
                                        ),
                                        locale,
                                    )}
                                </span>
                            </p>
                            {log.error ? (
                                <p className="mt-2 text-sm break-words text-danger-fg">
                                    {t('email.logs.error')}: {log.error}
                                </p>
                            ) : null}
                        </li>
                    ))}
                </ul>
                <Pagination
                    links={logs.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('email.logs.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                            {t('email.logs.title')}
                        </h1>
                        <p className="mt-1 max-w-prose text-base text-ink-muted">
                            {t('email.logs.lead')}
                        </p>
                        <p className="mt-1 text-sm text-ink-muted">
                            {t('email.logs.retention')}
                        </p>
                    </div>
                    <ButtonLink
                        href={templatesIndex.url()}
                        variant="outline"
                        leadingIcon={
                            <FileText aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('email.logs.templatesLink')}
                    </ButtonLink>
                </div>

                <nav
                    aria-label={t('email.logs.filterLabel')}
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
                                    ...(filters.type
                                        ? { type: filters.type }
                                        : {}),
                                    ...(filters.q ? { q: filters.q } : {}),
                                    ...(filters.from
                                        ? { from: filters.from }
                                        : {}),
                                    ...(filters.to ? { to: filters.to } : {}),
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
                    onSubmit={submit}
                    className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <FormField label={t('email.logs.search')}>
                        <Input
                            type="search"
                            name="q"
                            maxLength={100}
                            value={draft.q}
                            onChange={(event) =>
                                setDraft({ ...draft, q: event.target.value })
                            }
                        />
                    </FormField>
                    <FormField label={t('email.logs.type')}>
                        <Select
                            name="type"
                            value={draft.type}
                            onChange={(event) =>
                                setDraft({ ...draft, type: event.target.value })
                            }
                        >
                            <option value="">{t('email.logs.typeAll')}</option>
                            {types.map((type) => (
                                <option key={type} value={type}>
                                    {t(`email.type.${type}`)}
                                </option>
                            ))}
                        </Select>
                    </FormField>
                    <FormField label={t('email.logs.from')}>
                        <Input
                            type="date"
                            name="from"
                            value={draft.from}
                            onChange={(event) =>
                                setDraft({ ...draft, from: event.target.value })
                            }
                        />
                    </FormField>
                    <FormField label={t('email.logs.to')}>
                        <Input
                            type="date"
                            name="to"
                            value={draft.to}
                            onChange={(event) =>
                                setDraft({ ...draft, to: event.target.value })
                            }
                        />
                    </FormField>
                    <div className="flex flex-wrap gap-3 sm:col-span-2 lg:col-span-4">
                        <Button type="submit" variant="secondary">
                            {t('email.logs.apply')}
                        </Button>
                        <Button type="button" variant="ghost" onClick={clear}>
                            {t('email.logs.clear')}
                        </Button>
                    </div>
                </form>

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>
        </>
    );
}

EmailLogsIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
