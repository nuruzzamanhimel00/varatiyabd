import { router } from '@inertiajs/react';
import { Building2, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { PageTitle } from '@/components/PageTitle';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Pagination } from '@/components/ui/Pagination';
import { Select } from '@/components/ui/Select';
import { Skeleton } from '@/components/ui/Skeleton';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { formatDate, formatNumber, formatTaka } from '@/lib/format';
import { localizedHref } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/admin/properties';
import type {
    AdminPropertyIndexProps,
    ListingStatus,
} from '@/types/seller-property';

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

export default function AdminProperties({
    properties,
    filters,
    statuses,
    counts,
    categories,
}: AdminPropertyIndexProps) {
    const t = useT();
    const { locale } = useLocale();
    const navigating = useNavigating();
    const [search, setSearch] = useState(filters.search);
    const [category, setCategory] = useState(
        filters.category === null ? '' : String(filters.category),
    );

    const total = Object.values(counts).reduce(
        (sum, value) => sum + (value ?? 0),
        0,
    );

    function visit(
        status: ListingStatus | 'all',
        query: string,
        categoryId: string,
    ): void {
        const params: Record<string, string> = { status };

        if (query.trim() !== '') {
            params.search = query.trim();
        }

        if (categoryId !== '') {
            params.category = categoryId;
        }

        router.get(localizedHref(index.url(), locale), params, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function onSubmit(event: FormEvent): void {
        event.preventDefault();
        visit(filters.status, search, category);
    }

    const tabs: Array<ListingStatus | 'all'> = ['all', ...statuses];

    return (
        <>
            <PageTitle title={t('properties.admin.title')} />
            <div className="space-y-6">
                <header>
                    <h1 className="text-2xl font-bold text-ink">
                        {t('properties.admin.title')}
                    </h1>
                    <p className="mt-1 text-base text-ink-muted">
                        {t('properties.admin.intro')}
                    </p>
                </header>

                <nav aria-label={t('properties.list.filterLabel')}>
                    <ul className="flex flex-wrap gap-2">
                        {tabs.map((status) => {
                            const active = status === filters.status;
                            const count =
                                status === 'all'
                                    ? total
                                    : (counts[status] ?? 0);

                            return (
                                <li key={status}>
                                    <AppLink
                                        href={index.url({
                                            query: {
                                                status,
                                                ...(filters.search
                                                    ? { search: filters.search }
                                                    : {}),
                                                ...(filters.category !== null
                                                    ? {
                                                          category:
                                                              filters.category,
                                                      }
                                                    : {}),
                                            },
                                        })}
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
                                        {status === 'all'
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

                <form
                    onSubmit={onSubmit}
                    role="search"
                    className="grid gap-3 rounded-card border border-line bg-surface p-4 sm:grid-cols-[1fr_14rem_auto] sm:items-end"
                >
                    <FormField label={t('properties.admin.search')}>
                        <Input
                            type="search"
                            name="search"
                            value={search}
                            maxLength={100}
                            placeholder={t(
                                'properties.admin.searchPlaceholder',
                            )}
                            onChange={(event) => setSearch(event.target.value)}
                        />
                    </FormField>
                    <FormField label={t('properties.basics.category')}>
                        <Select
                            name="category"
                            value={category}
                            onChange={(event) =>
                                setCategory(event.target.value)
                            }
                        >
                            <option value="">
                                {t('properties.admin.allCategories')}
                            </option>
                            {categories.map((row) => (
                                <option key={row.id} value={row.id}>
                                    {locale === 'en'
                                        ? row.name_en
                                        : row.name_bn}
                                </option>
                            ))}
                        </Select>
                    </FormField>
                    <Button
                        type="submit"
                        leadingIcon={
                            <Search aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('common.search')}
                    </Button>
                </form>

                {navigating ? (
                    <div className="space-y-3" aria-busy="true">
                        <span className="sr-only">{t('common.loading')}</span>
                        {[0, 1, 2, 3].map((key) => (
                            <Skeleton
                                key={key}
                                className="h-24 w-full rounded-card"
                            />
                        ))}
                    </div>
                ) : properties.data.length === 0 ? (
                    <EmptyState
                        icon={<Building2 />}
                        title={t('properties.admin.emptyTitle')}
                        description={t('properties.admin.emptyBody')}
                    />
                ) : (
                    <ul className="space-y-3">
                        {properties.data.map((row) => (
                            <li key={row.id}>
                                <article className="flex flex-col gap-4 rounded-card border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-center">
                                    <div className="aspect-4/3 w-full shrink-0 overflow-hidden rounded-control bg-surface-sunken sm:w-32">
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
                                    <div className="min-w-0 flex-1 space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-semibold text-ink">
                                                <AppLink
                                                    href={show.url({
                                                        property: row.id,
                                                    })}
                                                    className="hover:underline"
                                                >
                                                    {row.title}
                                                </AppLink>
                                            </h2>
                                            <StatusBadge status={row.status} />
                                        </div>
                                        <p className="text-sm text-ink-muted">
                                            #{formatNumber(row.id, locale)} ·{' '}
                                            {formatTaka(
                                                row.monthly_rent,
                                                locale,
                                            )}{' '}
                                            ·{' '}
                                            {[
                                                row.category_name,
                                                row.location_label,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                        <p className="text-sm text-ink-muted">
                                            {t('properties.admin.owner', {
                                                name: row.owner_name,
                                            })}
                                            {row.owner_status !== 'approved'
                                                ? ` (${t(`status.${row.owner_status}`)})`
                                                : ''}
                                            {' · '}
                                            {t('properties.admin.photoCount', {
                                                count: row.images_count,
                                            })}
                                            {row.submitted_at
                                                ? ` · ${formatDate(row.submitted_at, locale)}`
                                                : ''}
                                        </p>
                                    </div>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.get(
                                                localizedHref(
                                                    show.url({
                                                        property: row.id,
                                                    }),
                                                    locale,
                                                ),
                                            )
                                        }
                                    >
                                        {t('properties.admin.review')}
                                    </Button>
                                </article>
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination links={properties.links} />
            </div>
        </>
    );
}

AdminProperties.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
