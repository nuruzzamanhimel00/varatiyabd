import { router, usePage } from '@inertiajs/react';
import { MapPin, Pencil, Plus, Search, Upload } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PlaceStatusBadge } from '@/components/places/PlaceStatusBadge';
import { placeLocation, placeName } from '@/components/places/placeName';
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
import { formatNumber, formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminLayout } from '@/layouts';
import { create, edit, index } from '@/routes/admin/places';
import { create as importCreate } from '@/routes/admin/places/import';
import type {
    PaginatedData,
    PlaceRow,
    PlaceSource,
    PlaceStatus,
} from '@/types/places';
import type { PageProps } from '@/types/shared';

type Filter = PlaceStatus | 'all';

type Props = PageProps<{
    places: PaginatedData<PlaceRow>;
    filters: { status: Filter; category: string; source: string; q: string };
    counts: Record<Filter, number>;
    statuses: PlaceStatus[];
    categories: string[];
    sources: PlaceSource[];
}>;

export default function PlacesIndex() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { places, filters, counts, statuses, categories, sources } =
        usePage<Props>().props;
    const [search, setSearch] = useState(filters.q);

    const go = (next: Partial<typeof filters>) => {
        const merged = { ...filters, ...next };
        const query: Record<string, string> = {};

        if (merged.status !== 'all') {
            query.status = merged.status;
        }

        for (const key of ['category', 'source', 'q'] as const) {
            if (merged[key] !== '') {
                query[key] = merged[key];
            }
        }

        router.get(localize(index.url({ query })), {}, { preserveState: true });
    };

    const submitSearch = (event: FormEvent) => {
        event.preventDefault();
        go({ q: search.trim() });
    };

    const tabs: { id: Filter; label: string }[] = [
        { id: 'pending', label: t('places.status.pending') },
        { id: 'all', label: t('places.filter.all') },
        ...statuses
            .filter((status) => status !== 'pending')
            .map((status) => ({
                id: status,
                label: t(`places.status.${status}`),
            })),
    ];

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-3">
                {[0, 1, 2].map((item) => (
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
                title={t('places.empty.title')}
                description={t('places.empty.body')}
                action={
                    <ButtonLink href={create.url()}>
                        {t('places.new')}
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
                            className="flex flex-col gap-3 rounded-card border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div className="min-w-0 space-y-1">
                                <h2 className="text-lg font-semibold text-ink">
                                    <AppLink
                                        href={edit.url(place.id)}
                                        className="break-words hover:underline"
                                    >
                                        {placeName(place, locale)}
                                    </AppLink>
                                </h2>
                                <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-muted">
                                    <span>
                                        {t(`places.category.${place.category}`)}
                                    </span>
                                    {placeLocation(place, locale) ? (
                                        <span>
                                            {placeLocation(place, locale)}
                                        </span>
                                    ) : null}
                                    <span>
                                        {t(`places.source.${place.source}`)}
                                    </span>
                                    {place.submitted_by ? (
                                        <span>
                                            {t('places.submittedBy', {
                                                name: place.submitted_by,
                                            })}
                                        </span>
                                    ) : null}
                                    {place.updated_at ? (
                                        <span>
                                            {formatRelativeTime(
                                                place.updated_at,
                                                locale,
                                            )}
                                        </span>
                                    ) : null}
                                </p>
                            </div>
                            <div className="flex shrink-0 flex-wrap items-center gap-2">
                                {(place.duplicate_count ?? 0) > 0 ? (
                                    <Badge tone="warning">
                                        {t('places.duplicates.badge', {
                                            count: formatNumber(
                                                place.duplicate_count ?? 0,
                                                locale,
                                            ),
                                        })}
                                    </Badge>
                                ) : null}
                                {!place.is_public ? (
                                    <Badge>{t('places.hiddenBadge')}</Badge>
                                ) : null}
                                <PlaceStatusBadge status={place.status} />
                                <ButtonLink
                                    href={edit.url(place.id)}
                                    variant="outline"
                                    size="sm"
                                    leadingIcon={
                                        <Pencil
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                    }
                                >
                                    {place.status === 'pending'
                                        ? t('places.review')
                                        : t('common.edit')}
                                    <span className="sr-only">
                                        {' '}
                                        - {placeName(place, locale)}
                                    </span>
                                </ButtonLink>
                            </div>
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
            <PageTitle title={t('places.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                            {t('places.title')}
                        </h1>
                        <p className="mt-1 max-w-prose text-base text-ink-muted">
                            {t('places.subtitle')}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <ButtonLink
                            href={importCreate.url()}
                            variant="outline"
                            leadingIcon={
                                <Upload aria-hidden="true" className="size-5" />
                            }
                        >
                            {t('places.import.title')}
                        </ButtonLink>
                        <ButtonLink
                            href={create.url()}
                            leadingIcon={
                                <Plus aria-hidden="true" className="size-5" />
                            }
                        >
                            {t('places.new')}
                        </ButtonLink>
                    </div>
                </div>

                <div
                    role="group"
                    aria-label={t('places.filter.status')}
                    className="mt-6 flex flex-wrap gap-2"
                >
                    {tabs.map((tab) => {
                        const active = filters.status === tab.id;

                        return (
                            <button
                                key={tab.id}
                                type="button"
                                aria-pressed={active}
                                onClick={() => go({ status: tab.id })}
                                className={cn(
                                    'inline-flex min-h-11 items-center gap-2 rounded-pill border px-4 text-base font-medium',
                                    active
                                        ? 'border-brand-600 bg-brand-600 text-white'
                                        : 'border-line-strong bg-surface text-ink hover:bg-surface-sunken',
                                )}
                            >
                                {tab.label}
                                <span className="tabular-nums">
                                    {formatNumber(counts[tab.id], locale)}
                                </span>
                            </button>
                        );
                    })}
                </div>

                <form
                    onSubmit={submitSearch}
                    role="search"
                    className="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem_12rem_auto] sm:items-end"
                >
                    <FormField id="places-q" label={t('places.filter.search')}>
                        <Input
                            type="search"
                            name="q"
                            maxLength={100}
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                        />
                    </FormField>
                    <FormField
                        id="places-category"
                        label={t('places.field.category')}
                    >
                        <Select
                            value={filters.category}
                            onChange={(event) =>
                                go({ category: event.target.value })
                            }
                        >
                            <option value="">
                                {t('places.filter.allCategories')}
                            </option>
                            {categories.map((category) => (
                                <option key={category} value={category}>
                                    {t(`places.category.${category}`)}
                                </option>
                            ))}
                        </Select>
                    </FormField>
                    <FormField
                        id="places-source"
                        label={t('places.field.source')}
                    >
                        <Select
                            value={filters.source}
                            onChange={(event) =>
                                go({ source: event.target.value })
                            }
                        >
                            <option value="">
                                {t('places.filter.allSources')}
                            </option>
                            {sources.map((source) => (
                                <option key={source} value={source}>
                                    {t(`places.source.${source}`)}
                                </option>
                            ))}
                        </Select>
                    </FormField>
                    <Button
                        type="submit"
                        variant="outline"
                        leadingIcon={
                            <Search aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('common.search')}
                    </Button>
                </form>

                <div aria-busy={loading} className="mt-6">
                    {content}
                </div>
            </div>
        </>
    );
}

PlacesIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
