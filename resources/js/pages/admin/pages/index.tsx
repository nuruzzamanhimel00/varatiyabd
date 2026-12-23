import { router, usePage } from '@inertiajs/react';
import {
    ExternalLink,
    FilePlus2,
    FileText,
    Pencil,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { CmsStateBadge } from '@/components/cms/CmsStateBadge';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { EmptyState } from '@/components/ui/EmptyState';
import { Input } from '@/components/ui/Input';
import { Pagination } from '@/components/ui/Pagination';
import { Skeleton } from '@/components/ui/Skeleton';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatRelativeTime, localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminLayout } from '@/layouts';
import { create, edit, index } from '@/routes/admin/pages';
import type { PageProps } from '@/types/shared';
import type {
    CmsBuiltinRow,
    CmsPageRow,
    CmsState,
    PaginatedData,
} from '@/types/cms';

type Filter = CmsState | 'all';

type Props = PageProps<{
    pages: PaginatedData<CmsPageRow>;
    filters: { status: Filter; q: string };
    counts: Record<Filter, number>;
    states: CmsState[];
    builtin: CmsBuiltinRow[];
}>;

export default function CmsPagesIndex() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { pages, filters, counts, states, builtin } = usePage<Props>().props;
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

        router.get(localize(index.url({ query })), {}, { preserveState: true });
    };

    const tabs: { id: Filter; label: string; count: number }[] = [
        { id: 'all', label: t('cms.filter.all'), count: counts.all },
        ...states.map((state) => ({
            id: state,
            label: t(`cms.state.${state}`),
            count: counts[state],
        })),
    ];

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-3">
                {[0, 1, 2].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-20 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (pages.data.length === 0) {
        content = (
            <EmptyState
                icon={<FileText />}
                title={t('cms.empty.title')}
                description={t('cms.empty.body')}
                action={
                    <ButtonLink href={create.url()}>{t('cms.new')}</ButtonLink>
                }
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {pages.data.map((page) => (
                        <li
                            key={page.id}
                            className="flex flex-col gap-3 rounded-card border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div className="min-w-0 space-y-1">
                                <h3 className="text-lg font-semibold text-ink">
                                    <AppLink
                                        href={edit.url(page.id)}
                                        className="break-words hover:underline"
                                    >
                                        {page.title}
                                    </AppLink>
                                </h3>
                                <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-muted">
                                    <span dir="ltr" className="break-all">
                                        {page.url}
                                    </span>
                                    {page.kind === 'static' ? (
                                        <Badge>{t('cms.kind.static')}</Badge>
                                    ) : null}
                                    {page.show_in_footer ? (
                                        <span>{t('cms.inFooter')}</span>
                                    ) : null}
                                    {page.updated_at ? (
                                        <span>
                                            {t('cms.updatedAgo', {
                                                time: formatRelativeTime(
                                                    page.updated_at,
                                                    locale,
                                                ),
                                            })}
                                            {page.updated_by
                                                ? ` - ${page.updated_by}`
                                                : ''}
                                        </span>
                                    ) : null}
                                </p>
                            </div>
                            <div className="flex shrink-0 items-center gap-3">
                                <CmsStateBadge state={page.state} />
                                <ButtonLink
                                    href={edit.url(page.id)}
                                    variant="outline"
                                    size="sm"
                                >
                                    {t('common.edit')}
                                    <span className="sr-only">
                                        {' '}
                                        - {page.title}
                                    </span>
                                </ButtonLink>
                            </div>
                        </li>
                    ))}
                </ul>
                <Pagination
                    links={pages.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('cms.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                            {t('cms.title')}
                        </h1>
                        <p className="mt-1 max-w-prose text-base text-ink-muted">
                            {t('cms.subtitle')}
                        </p>
                    </div>
                    <ButtonLink
                        href={create.url()}
                        leadingIcon={
                            <FilePlus2 aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('cms.new')}
                    </ButtonLink>
                </div>

                <section aria-labelledby="cms-builtin-title" className="mt-8">
                    <h2
                        id="cms-builtin-title"
                        className="text-xl font-semibold text-ink"
                    >
                        {t('cms.builtin.title')}
                    </h2>
                    <p className="mt-1 text-sm text-ink-muted">
                        {t('cms.builtin.hint')}
                    </p>
                    <ul className="mt-3 grid gap-3 sm:grid-cols-2">
                        {builtin.map((page) => (
                            <li
                                key={page.slug}
                                className="flex items-center justify-between gap-3 rounded-card border border-line bg-surface p-3"
                            >
                                <div className="min-w-0">
                                    <p className="font-semibold break-words text-ink">
                                        {page.title}
                                    </p>
                                    <p className="mt-0.5 text-sm text-ink-muted">
                                        {page.state === null ? (
                                            t('cms.builtin.default')
                                        ) : (
                                            <CmsStateBadge state={page.state} />
                                        )}
                                    </p>
                                </div>
                                <div className="flex shrink-0 items-center gap-1">
                                    <ButtonLink
                                        href={
                                            page.override_id === null
                                                ? create.url({
                                                      query: {
                                                          slug: page.slug,
                                                      },
                                                  })
                                                : edit.url(page.override_id)
                                        }
                                        variant="outline"
                                        size="sm"
                                        leadingIcon={
                                            <Pencil
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                        }
                                    >
                                        {page.override_id === null
                                            ? t('cms.builtin.customise')
                                            : t('common.edit')}
                                        <span className="sr-only">
                                            {' '}
                                            - {page.title}
                                        </span>
                                    </ButtonLink>
                                    <a
                                        href={page.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex size-11 items-center justify-center rounded-pill text-ink-muted hover:bg-surface-sunken hover:text-ink"
                                    >
                                        <ExternalLink
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                        <span className="sr-only">
                                            {t('cms.viewLive')} - {page.title}
                                        </span>
                                    </a>
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>

                <section aria-labelledby="cms-all-title" className="mt-10">
                    <h2
                        id="cms-all-title"
                        className="text-xl font-semibold text-ink"
                    >
                        {t('cms.all.title')}
                    </h2>

                    <nav
                        aria-label={t('cms.filter.label')}
                        className="mt-3 flex flex-wrap gap-1 border-b border-line"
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
                                <span className="rounded-pill bg-surface-sunken px-2 text-sm tabular-nums">
                                    {localizeDigits(tab.count, locale)}
                                </span>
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
                                htmlFor="cms-search"
                                className="mb-1 block text-sm font-medium text-ink"
                            >
                                {t('cms.search')}
                            </label>
                            <Input
                                id="cms-search"
                                type="search"
                                name="q"
                                maxLength={100}
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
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
                </section>
            </div>
        </>
    );
}

CmsPagesIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
