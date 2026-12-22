import { ChevronRight, FolderOpen, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { PageTitle } from '@/components/PageTitle';
import { ActiveToggle } from '@/components/catalog/ActiveToggle';
import { AdminTable } from '@/components/catalog/AdminTable';
import type { AdminTableColumn } from '@/components/catalog/AdminTable';
import { LocationDialog } from '@/components/catalog/LocationDialog';
import { ReorderButtons } from '@/components/catalog/ReorderButtons';
import { localizedName } from '@/components/catalog/types';
import { localizeDigits } from '@/lib/format';
import type {
    BreadcrumbItem,
    LocationLevel,
    LocationRow,
    Paginated,
    ReferenceRow,
} from '@/components/catalog/types';
import {
    useCatalogRequest,
    useNavigating,
} from '@/components/catalog/useCatalogRequest';
import { AppLink } from '@/components/AppLink';
import {
    Button,
    ButtonLink,
    ConfirmDialog,
    EmptyState,
    Pagination,
} from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { cn } from '@/lib/utils';
import {
    destroy,
    index,
    move,
    store,
    toggle,
    update,
} from '@/routes/admin/locations';

type Props = {
    level: LocationLevel;
    parent: (ReferenceRow & { level: LocationLevel }) | null;
    breadcrumb: BreadcrumbItem[];
    tabs: LocationLevel[];
    cities: ReferenceRow[];
    items: Paginated<LocationRow>;
};

/** Level listed when opening a row of the given level. */
const drillLevel: Partial<Record<LocationLevel, LocationLevel>> = {
    division: 'district',
    district: 'upazila',
    upazila: 'area',
};

const listUrl = (level: LocationLevel, parent: number) =>
    index.url({ query: { level, parent } });

export default function LocationsIndex({
    level,
    parent,
    breadcrumb,
    tabs,
    cities,
    items,
}: Props) {
    const t = useT();
    const { locale } = useLocale();
    const navigating = useNavigating();
    const { send, pending } = useCatalogRequest();
    const [creating, setCreating] = useState(false);
    const [editing, setEditing] = useState<LocationRow | null>(null);
    const [deleting, setDeleting] = useState<LocationRow | null>(null);

    const offset = (items.from ?? 1) - 1;
    const levelLabel = t(`catalog.locations.level.${level}`);
    const childLevel = drillLevel[level];
    const hasCoordinates = level === 'city' || level === 'area';

    const columns: AdminTableColumn<LocationRow>[] = [
        {
            key: 'name',
            header: t('catalog.categories.name'),
            cell: (row) => (
                <span className="block text-start">
                    <span className="block font-semibold text-ink">
                        {localizedName(row, locale)}
                    </span>
                    <span
                        className="block text-sm text-ink-muted"
                        lang={locale === 'bn' ? 'en' : 'bn'}
                    >
                        {locale === 'bn' ? row.name_en : row.name_bn}
                    </span>
                </span>
            ),
        },
        {
            key: 'slug',
            header: hasCoordinates
                ? t('catalog.locations.slugAndCoordinates')
                : t('catalog.common.slug'),
            cell: (row) => (
                <span className="block text-start">
                    <code className="text-sm text-ink-muted">{row.slug}</code>
                    {hasCoordinates &&
                    row.latitude !== null &&
                    row.longitude !== null ? (
                        <span
                            className="block text-sm text-ink-subtle"
                            dir="ltr"
                        >
                            {localizeDigits(row.latitude, locale)},{' '}
                            {localizeDigits(row.longitude, locale)}
                        </span>
                    ) : null}
                </span>
            ),
        },
        {
            key: 'counts',
            header: t('catalog.locations.contents'),
            cell: (row) => (
                <span className="text-sm text-ink-muted">
                    {childLevel !== undefined
                        ? t('catalog.locations.countsWithChildren', {
                              children: row.children_count,
                              listings: row.properties_count,
                          })
                        : t('catalog.locations.countsListings', {
                              listings: row.properties_count,
                          })}
                </span>
            ),
        },
        {
            key: 'status',
            header: t('catalog.common.status'),
            cell: (row) => (
                <ActiveToggle
                    active={row.is_active}
                    name={localizedName(row, locale)}
                    pending={pending}
                    onChange={(next) =>
                        send(toggle({ level, id: row.id }), { is_active: next })
                    }
                />
            ),
        },
        {
            key: 'order',
            header: t('catalog.common.order'),
            cell: (row, position) => (
                <ReorderButtons
                    name={localizedName(row, locale)}
                    pending={pending}
                    disableUp={offset + position === 0}
                    disableDown={offset + position === items.total - 1}
                    onMove={(direction) =>
                        send(move({ level, id: row.id }), { direction })
                    }
                />
            ),
        },
        {
            key: 'actions',
            header: t('catalog.common.actions'),
            cell: (row) => (
                <div className="flex flex-wrap justify-end gap-1 md:justify-start">
                    {childLevel !== undefined ? (
                        <ButtonLink
                            href={listUrl(childLevel, row.id)}
                            variant="secondary"
                            size="sm"
                            leadingIcon={
                                <FolderOpen
                                    aria-hidden="true"
                                    className="size-4"
                                />
                            }
                            aria-label={t('catalog.locations.openNamed', {
                                name: localizedName(row, locale),
                            })}
                        >
                            {t('catalog.locations.open')}
                        </ButtonLink>
                    ) : null}
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('catalog.common.editNamed', {
                            name: localizedName(row, locale),
                        })}
                        onClick={() => setEditing(row)}
                    >
                        <Pencil aria-hidden="true" className="size-5" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        title={
                            row.can_delete
                                ? undefined
                                : t('catalog.locations.cannotDelete')
                        }
                        aria-label={t('catalog.common.deleteNamed', {
                            name: localizedName(row, locale),
                        })}
                        disabled={!row.can_delete}
                        onClick={() => setDeleting(row)}
                    >
                        <Trash2
                            aria-hidden="true"
                            className={cn(
                                'size-5',
                                row.can_delete && 'text-danger-fg',
                            )}
                        />
                    </Button>
                </div>
            ),
        },
    ];

    let body: ReactNode;

    if (items.data.length === 0 && !navigating) {
        body = (
            <EmptyState
                title={t('catalog.locations.emptyTitle', { level: levelLabel })}
                description={t('catalog.locations.emptyBody')}
                action={
                    <Button
                        onClick={() => setCreating(true)}
                        leadingIcon={
                            <Plus aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('catalog.locations.add', { level: levelLabel })}
                    </Button>
                }
            />
        );
    } else {
        body = (
            <>
                <AdminTable
                    caption={t('catalog.locations.tableCaption', {
                        level: levelLabel,
                    })}
                    columns={columns}
                    rows={items.data}
                    rowKey={(row) => row.id}
                    loading={navigating}
                    rowClassName={(row) =>
                        row.is_active ? undefined : 'bg-surface-muted/60'
                    }
                />
                <Pagination links={items.links} className="mt-6" />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('catalog.locations.title')} />

            <div className="mx-auto max-w-6xl space-y-6">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-ink">
                            {t('catalog.locations.title')}
                        </h1>
                        <p className="mt-1 max-w-2xl text-ink-muted">
                            {t('catalog.locations.intro')}
                        </p>
                    </div>
                    <Button
                        onClick={() => setCreating(true)}
                        leadingIcon={
                            <Plus aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('catalog.locations.add', { level: levelLabel })}
                    </Button>
                </header>

                <nav aria-label={t('catalog.locations.breadcrumb')}>
                    <ol className="flex flex-wrap items-center gap-1 text-sm">
                        <li>
                            <AppLink
                                href={index.url()}
                                aria-current={
                                    breadcrumb.length === 0 ? 'page' : undefined
                                }
                                className="inline-flex min-h-11 items-center rounded-control px-2 font-medium text-brand-700 hover:underline aria-[current=page]:text-ink aria-[current=page]:no-underline"
                            >
                                {t('catalog.locations.root')}
                            </AppLink>
                        </li>
                        {breadcrumb.map((crumb, position) => {
                            const target = drillLevel[crumb.level];
                            const last = position === breadcrumb.length - 1;

                            return (
                                <li
                                    key={`${crumb.level}-${crumb.id}`}
                                    className="flex items-center gap-1"
                                >
                                    <ChevronRight
                                        aria-hidden="true"
                                        className="size-4 text-ink-subtle rtl:rotate-180"
                                    />
                                    {target !== undefined && !last ? (
                                        <AppLink
                                            href={listUrl(target, crumb.id)}
                                            className="inline-flex min-h-11 items-center rounded-control px-2 font-medium text-brand-700 hover:underline"
                                        >
                                            {localizedName(crumb, locale)}
                                        </AppLink>
                                    ) : (
                                        <span
                                            aria-current="page"
                                            className="px-2 font-semibold text-ink"
                                        >
                                            {localizedName(crumb, locale)}
                                        </span>
                                    )}
                                </li>
                            );
                        })}
                    </ol>
                </nav>

                {tabs.length > 1 && parent !== null ? (
                    <nav
                        aria-label={t('catalog.locations.levels')}
                        className="flex gap-1 border-b border-line"
                    >
                        {tabs.map((tab) => (
                            <AppLink
                                key={tab}
                                href={listUrl(tab, parent.id)}
                                aria-current={
                                    tab === level ? 'page' : undefined
                                }
                                className={cn(
                                    '-mb-px inline-flex min-h-11 items-center border-b-2 px-4 font-medium',
                                    tab === level
                                        ? 'border-brand-600 text-brand-800'
                                        : 'border-transparent text-ink-muted hover:text-ink',
                                )}
                            >
                                {t(`catalog.locations.levelPlural.${tab}`)}
                            </AppLink>
                        ))}
                    </nav>
                ) : null}

                {body}
            </div>

            <LocationDialog
                open={creating}
                onClose={() => setCreating(false)}
                level={level}
                parentId={parent?.id ?? null}
                cities={cities}
                route={store()}
            />
            <LocationDialog
                open={editing !== null}
                onClose={() => setEditing(null)}
                level={level}
                parentId={parent?.id ?? null}
                cities={cities}
                route={update({ level, id: editing?.id ?? 0 })}
                row={editing ?? undefined}
            />
            <ConfirmDialog
                open={deleting !== null}
                onClose={() => setDeleting(null)}
                onConfirm={() => {
                    if (deleting) {
                        send(
                            destroy({ level, id: deleting.id }),
                            undefined,
                            () => setDeleting(null),
                        );
                    }
                }}
                title={t('catalog.common.deleteTitle', {
                    name: deleting ? localizedName(deleting, locale) : '',
                })}
                description={t('catalog.locations.deleteBody')}
                confirmLabel={t('common.delete')}
                destructive
                loading={pending}
            />
        </>
    );
}

LocationsIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
