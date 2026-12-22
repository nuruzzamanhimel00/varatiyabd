import { Pencil, Plus, Settings2, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { PageTitle } from '@/components/PageTitle';
import { ActiveToggle } from '@/components/catalog/ActiveToggle';
import { AdminTable } from '@/components/catalog/AdminTable';
import type { AdminTableColumn } from '@/components/catalog/AdminTable';
import { CategoryIcon } from '@/components/catalog/CategoryIcon';
import { NamedItemDialog } from '@/components/catalog/NamedItemDialog';
import { ReorderButtons } from '@/components/catalog/ReorderButtons';
import { localizedName } from '@/components/catalog/types';
import type { CategorySummary, Paginated } from '@/components/catalog/types';
import {
    useCatalogRequest,
    useNavigating,
} from '@/components/catalog/useCatalogRequest';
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
import {
    destroy,
    move,
    show,
    store,
    toggle,
    update,
} from '@/routes/admin/categories';

type Props = {
    categories: Paginated<CategorySummary>;
};

export default function CategoriesIndex({ categories }: Props) {
    const t = useT();
    const { locale } = useLocale();
    const navigating = useNavigating();
    const { send, pending } = useCatalogRequest();
    const [creating, setCreating] = useState(false);
    const [editing, setEditing] = useState<CategorySummary | null>(null);
    const [deleting, setDeleting] = useState<CategorySummary | null>(null);

    const rows = categories.data;
    const offset = (categories.from ?? 1) - 1;

    const columns: AdminTableColumn<CategorySummary>[] = [
        {
            key: 'name',
            header: t('catalog.categories.name'),
            cell: (row) => (
                <span className="flex items-center gap-3 text-start">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-control bg-brand-50 text-brand-700">
                        <CategoryIcon name={row.icon} />
                    </span>
                    <span className="min-w-0">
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
                </span>
            ),
        },
        {
            key: 'slug',
            header: t('catalog.common.slug'),
            cell: (row) => (
                <code className="text-sm text-ink-muted">{row.slug}</code>
            ),
        },
        {
            key: 'counts',
            header: t('catalog.categories.contents'),
            cell: (row) => (
                <span className="text-sm text-ink-muted">
                    {t('catalog.categories.counts', {
                        subcategories: row.subcategories_count,
                        attributes: row.attributes_count,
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
                        send(toggle(row.id), { is_active: next })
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
                    disableDown={offset + position === categories.total - 1}
                    onMove={(direction) => send(move(row.id), { direction })}
                />
            ),
        },
        {
            key: 'actions',
            header: t('catalog.common.actions'),
            cell: (row) => (
                <div className="flex flex-wrap justify-end gap-1 md:justify-start">
                    <ButtonLink
                        href={show.url(row.id)}
                        variant="secondary"
                        size="sm"
                        leadingIcon={
                            <Settings2 aria-hidden="true" className="size-4" />
                        }
                        aria-label={t('catalog.categories.manageNamed', {
                            name: localizedName(row, locale),
                        })}
                    >
                        {t('catalog.categories.manage')}
                    </ButtonLink>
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
                        aria-label={t('catalog.common.deleteNamed', {
                            name: localizedName(row, locale),
                        })}
                        onClick={() => setDeleting(row)}
                    >
                        <Trash2
                            aria-hidden="true"
                            className="size-5 text-danger-fg"
                        />
                    </Button>
                </div>
            ),
        },
    ];

    let body: ReactNode;

    if (rows.length === 0 && !navigating) {
        body = (
            <EmptyState
                title={t('catalog.categories.emptyTitle')}
                description={t('catalog.categories.emptyBody')}
                action={
                    <Button
                        onClick={() => setCreating(true)}
                        leadingIcon={
                            <Plus aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('catalog.categories.add')}
                    </Button>
                }
            />
        );
    } else {
        body = (
            <>
                <AdminTable
                    caption={t('catalog.categories.title')}
                    columns={columns}
                    rows={rows}
                    rowKey={(row) => row.id}
                    loading={navigating}
                    rowClassName={(row) =>
                        row.is_active ? undefined : 'bg-surface-muted/60'
                    }
                />
                <Pagination links={categories.links} className="mt-6" />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('catalog.categories.title')} />

            <div className="mx-auto max-w-6xl space-y-6">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-ink">
                            {t('catalog.categories.title')}
                        </h1>
                        <p className="mt-1 max-w-2xl text-ink-muted">
                            {t('catalog.categories.intro')}
                        </p>
                    </div>
                    <Button
                        onClick={() => setCreating(true)}
                        leadingIcon={
                            <Plus aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('catalog.categories.add')}
                    </Button>
                </header>

                {body}
            </div>

            <NamedItemDialog
                open={creating}
                onClose={() => setCreating(false)}
                mode="create"
                title={t('catalog.categories.addTitle')}
                route={store()}
            />
            <NamedItemDialog
                open={editing !== null}
                onClose={() => setEditing(null)}
                mode="edit"
                title={t('catalog.categories.editTitle')}
                route={update(editing?.id ?? 0)}
                initial={
                    editing
                        ? {
                              name_bn: editing.name_bn,
                              name_en: editing.name_en,
                              slug: editing.slug,
                              icon: editing.icon,
                          }
                        : undefined
                }
            />
            <ConfirmDialog
                open={deleting !== null}
                onClose={() => setDeleting(null)}
                onConfirm={() => {
                    if (deleting) {
                        send(destroy(deleting.id), undefined, () =>
                            setDeleting(null),
                        );
                    }
                }}
                title={t('catalog.common.deleteTitle', {
                    name: deleting ? localizedName(deleting, locale) : '',
                })}
                description={t('catalog.categories.deleteBody')}
                confirmLabel={t('common.delete')}
                destructive
                loading={pending}
            />
        </>
    );
}

CategoriesIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
