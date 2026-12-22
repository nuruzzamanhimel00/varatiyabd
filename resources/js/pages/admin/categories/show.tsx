import { ArrowLeft, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { PageTitle } from '@/components/PageTitle';
import { ActiveToggle } from '@/components/catalog/ActiveToggle';
import { AdminTable } from '@/components/catalog/AdminTable';
import type { AdminTableColumn } from '@/components/catalog/AdminTable';
import { AttributeDialog } from '@/components/catalog/AttributeDialog';
import { CategoryIcon } from '@/components/catalog/CategoryIcon';
import { NamedItemDialog } from '@/components/catalog/NamedItemDialog';
import { ReorderButtons } from '@/components/catalog/ReorderButtons';
import { localizedLabel, localizedName } from '@/components/catalog/types';
import type {
    AttributeRow,
    CategorySummary,
    SubcategoryRow,
} from '@/components/catalog/types';
import { useCatalogRequest } from '@/components/catalog/useCatalogRequest';
import {
    Badge,
    Button,
    ButtonLink,
    Card,
    CardBody,
    CardHeader,
    CardTitle,
    ConfirmDialog,
    EmptyState,
} from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { index, toggle, update } from '@/routes/admin/categories';
import * as attributeRoutes from '@/routes/admin/categories/attributes';
import * as subcategoryRoutes from '@/routes/admin/categories/subcategories';

type Props = {
    category: CategorySummary;
    subcategories: SubcategoryRow[];
    attributes: AttributeRow[];
};

export default function CategoryShow({
    category,
    subcategories,
    attributes,
}: Props) {
    const t = useT();
    const { locale } = useLocale();
    const { send, pending } = useCatalogRequest();

    const [editingCategory, setEditingCategory] = useState(false);
    const [subDialog, setSubDialog] = useState<
        'closed' | 'create' | SubcategoryRow
    >('closed');
    const [deletingSub, setDeletingSub] = useState<SubcategoryRow | null>(null);
    const [attributeDialog, setAttributeDialog] = useState<
        'closed' | 'create' | AttributeRow
    >('closed');
    const [deletingAttribute, setDeletingAttribute] =
        useState<AttributeRow | null>(null);

    const categoryName = localizedName(category, locale);

    const subcategoryColumns: AdminTableColumn<SubcategoryRow>[] = [
        {
            key: 'name',
            header: t('catalog.categories.name'),
            cell: (row) => (
                <span className="flex items-center gap-3 text-start">
                    <CategoryIcon name={row.icon} className="text-brand-700" />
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
            key: 'listings',
            header: t('catalog.common.listings'),
            cell: (row) => (
                <span className="text-ink-muted">{row.properties_count}</span>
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
                        send(
                            subcategoryRoutes.toggle({
                                category: category.id,
                                subcategory: row.id,
                            }),
                            { is_active: next },
                        )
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
                    disableUp={position === 0}
                    disableDown={position === subcategories.length - 1}
                    onMove={(direction) =>
                        send(
                            subcategoryRoutes.move({
                                category: category.id,
                                subcategory: row.id,
                            }),
                            { direction },
                        )
                    }
                />
            ),
        },
        {
            key: 'actions',
            header: t('catalog.common.actions'),
            cell: (row) => (
                <div className="flex justify-end gap-1 md:justify-start">
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('catalog.common.editNamed', {
                            name: localizedName(row, locale),
                        })}
                        onClick={() => setSubDialog(row)}
                    >
                        <Pencil aria-hidden="true" className="size-5" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('catalog.common.deleteNamed', {
                            name: localizedName(row, locale),
                        })}
                        onClick={() => setDeletingSub(row)}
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

    const attributeColumns: AdminTableColumn<AttributeRow>[] = [
        {
            key: 'label',
            header: t('catalog.attributes.label'),
            cell: (row) => (
                <span className="block text-start">
                    <span className="block font-semibold text-ink">
                        {localizedLabel(row, locale)}
                    </span>
                    <span
                        className="block text-sm text-ink-muted"
                        lang={locale === 'bn' ? 'en' : 'bn'}
                    >
                        {locale === 'bn' ? row.label_en : row.label_bn}
                    </span>
                </span>
            ),
        },
        {
            key: 'key',
            header: t('catalog.attributes.key'),
            cell: (row) => (
                <code className="text-sm text-ink-muted">{row.key}</code>
            ),
        },
        {
            key: 'type',
            header: t('catalog.attributes.type'),
            cell: (row) => (
                <span className="flex flex-wrap justify-end gap-1.5 md:justify-start">
                    <Badge tone="info">
                        {t(`catalog.attributes.type.${row.type}`)}
                    </Badge>
                    {row.is_required ? (
                        <Badge tone="warning">
                            {t('catalog.attributes.requiredBadge')}
                        </Badge>
                    ) : null}
                    {row.is_filterable ? (
                        <Badge tone="brand">
                            {t('catalog.attributes.filterableBadge')}
                        </Badge>
                    ) : null}
                    {row.subcategory_ids.length > 0 ? (
                        <Badge tone="neutral">
                            {t('catalog.attributes.scopeBadge', {
                                names: subcategories
                                    .filter((subcategory) =>
                                        row.subcategory_ids.includes(
                                            subcategory.id,
                                        ),
                                    )
                                    .map((subcategory) =>
                                        localizedName(subcategory, locale),
                                    )
                                    .join(', '),
                            })}
                        </Badge>
                    ) : null}
                </span>
            ),
        },
        {
            key: 'status',
            header: t('catalog.common.status'),
            cell: (row) => (
                <ActiveToggle
                    active={row.is_active}
                    name={localizedLabel(row, locale)}
                    pending={pending}
                    onChange={(next) =>
                        send(
                            attributeRoutes.toggle({
                                category: category.id,
                                attribute: row.id,
                            }),
                            { is_active: next },
                        )
                    }
                />
            ),
        },
        {
            key: 'order',
            header: t('catalog.common.order'),
            cell: (row, position) => (
                <ReorderButtons
                    name={localizedLabel(row, locale)}
                    pending={pending}
                    disableUp={position === 0}
                    disableDown={position === attributes.length - 1}
                    onMove={(direction) =>
                        send(
                            attributeRoutes.move({
                                category: category.id,
                                attribute: row.id,
                            }),
                            { direction },
                        )
                    }
                />
            ),
        },
        {
            key: 'actions',
            header: t('catalog.common.actions'),
            cell: (row) => (
                <div className="flex justify-end gap-1 md:justify-start">
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('catalog.common.editNamed', {
                            name: localizedLabel(row, locale),
                        })}
                        onClick={() => setAttributeDialog(row)}
                    >
                        <Pencil aria-hidden="true" className="size-5" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('catalog.common.deleteNamed', {
                            name: localizedLabel(row, locale),
                        })}
                        onClick={() => setDeletingAttribute(row)}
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

    return (
        <>
            <PageTitle title={categoryName} />

            <div className="mx-auto max-w-6xl space-y-8">
                <div>
                    <ButtonLink
                        href={index.url()}
                        variant="ghost"
                        size="sm"
                        leadingIcon={
                            <ArrowLeft
                                aria-hidden="true"
                                className="size-4 rtl:rotate-180"
                            />
                        }
                    >
                        {t('catalog.categories.back')}
                    </ButtonLink>
                </div>

                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-center gap-4">
                        <span className="flex size-14 shrink-0 items-center justify-center rounded-card bg-brand-50 text-brand-700">
                            <CategoryIcon
                                name={category.icon}
                                className="size-7"
                            />
                        </span>
                        <div>
                            <h1 className="text-2xl font-bold text-ink">
                                {categoryName}
                            </h1>
                            <p
                                className="text-ink-muted"
                                lang={locale === 'bn' ? 'en' : 'bn'}
                            >
                                {locale === 'bn'
                                    ? category.name_en
                                    : category.name_bn}
                                {' · '}
                                <code className="text-sm">{category.slug}</code>
                            </p>
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <ActiveToggle
                            active={category.is_active}
                            name={categoryName}
                            pending={pending}
                            onChange={(next) =>
                                send(toggle(category.id), { is_active: next })
                            }
                        />
                        <Button
                            variant="outline"
                            leadingIcon={
                                <Pencil aria-hidden="true" className="size-4" />
                            }
                            onClick={() => setEditingCategory(true)}
                        >
                            {t('common.edit')}
                        </Button>
                    </div>
                </header>

                <Card as="section" aria-labelledby="subcategories-heading">
                    <CardHeader className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <CardTitle id="subcategories-heading">
                                {t('catalog.subcategories.title')}
                            </CardTitle>
                            <p className="text-sm text-ink-muted">
                                {t('catalog.subcategories.intro')}
                            </p>
                        </div>
                        <Button
                            size="sm"
                            leadingIcon={
                                <Plus aria-hidden="true" className="size-4" />
                            }
                            onClick={() => setSubDialog('create')}
                        >
                            {t('catalog.subcategories.add')}
                        </Button>
                    </CardHeader>
                    <CardBody>
                        {subcategories.length === 0 ? (
                            <EmptyState
                                headingAs="h3"
                                title={t('catalog.subcategories.emptyTitle')}
                                description={t(
                                    'catalog.subcategories.emptyBody',
                                )}
                            />
                        ) : (
                            <AdminTable
                                caption={t('catalog.subcategories.title')}
                                columns={subcategoryColumns}
                                rows={subcategories}
                                rowKey={(row) => row.id}
                                rowClassName={(row) =>
                                    row.is_active
                                        ? undefined
                                        : 'bg-surface-muted/60'
                                }
                            />
                        )}
                    </CardBody>
                </Card>

                <Card as="section" aria-labelledby="attributes-heading">
                    <CardHeader className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <CardTitle id="attributes-heading">
                                {t('catalog.attributes.title')}
                            </CardTitle>
                            <p className="text-sm text-ink-muted">
                                {t('catalog.attributes.intro')}
                            </p>
                        </div>
                        <Button
                            size="sm"
                            leadingIcon={
                                <Plus aria-hidden="true" className="size-4" />
                            }
                            onClick={() => setAttributeDialog('create')}
                        >
                            {t('catalog.attributes.add')}
                        </Button>
                    </CardHeader>
                    <CardBody>
                        {attributes.length === 0 ? (
                            <EmptyState
                                headingAs="h3"
                                title={t('catalog.attributes.emptyTitle')}
                                description={t('catalog.attributes.emptyBody')}
                            />
                        ) : (
                            <AdminTable
                                caption={t('catalog.attributes.title')}
                                columns={attributeColumns}
                                rows={attributes}
                                rowKey={(row) => row.id}
                                rowClassName={(row) =>
                                    row.is_active
                                        ? undefined
                                        : 'bg-surface-muted/60'
                                }
                            />
                        )}
                    </CardBody>
                </Card>
            </div>

            <NamedItemDialog
                open={editingCategory}
                onClose={() => setEditingCategory(false)}
                mode="edit"
                title={t('catalog.categories.editTitle')}
                route={update(category.id)}
                initial={{
                    name_bn: category.name_bn,
                    name_en: category.name_en,
                    slug: category.slug,
                    icon: category.icon,
                }}
            />

            <NamedItemDialog
                open={subDialog !== 'closed'}
                onClose={() => setSubDialog('closed')}
                mode={
                    subDialog === 'create' || subDialog === 'closed'
                        ? 'create'
                        : 'edit'
                }
                title={t(
                    subDialog === 'create' || subDialog === 'closed'
                        ? 'catalog.subcategories.addTitle'
                        : 'catalog.subcategories.editTitle',
                )}
                route={
                    subDialog === 'create' || subDialog === 'closed'
                        ? subcategoryRoutes.store(category.id)
                        : subcategoryRoutes.update({
                              category: category.id,
                              subcategory: subDialog.id,
                          })
                }
                initial={
                    subDialog === 'create' || subDialog === 'closed'
                        ? undefined
                        : {
                              name_bn: subDialog.name_bn,
                              name_en: subDialog.name_en,
                              slug: subDialog.slug,
                              icon: subDialog.icon,
                          }
                }
            />

            <AttributeDialog
                open={attributeDialog !== 'closed'}
                onClose={() => setAttributeDialog('closed')}
                route={
                    attributeDialog === 'create' || attributeDialog === 'closed'
                        ? attributeRoutes.store(category.id)
                        : attributeRoutes.update({
                              category: category.id,
                              attribute: attributeDialog.id,
                          })
                }
                attribute={
                    attributeDialog === 'create' || attributeDialog === 'closed'
                        ? undefined
                        : attributeDialog
                }
                subcategories={subcategories}
            />

            <ConfirmDialog
                open={deletingSub !== null}
                onClose={() => setDeletingSub(null)}
                onConfirm={() => {
                    if (deletingSub) {
                        send(
                            subcategoryRoutes.destroy({
                                category: category.id,
                                subcategory: deletingSub.id,
                            }),
                            undefined,
                            () => setDeletingSub(null),
                        );
                    }
                }}
                title={t('catalog.common.deleteTitle', {
                    name: deletingSub ? localizedName(deletingSub, locale) : '',
                })}
                description={t('catalog.subcategories.deleteBody')}
                confirmLabel={t('common.delete')}
                destructive
                loading={pending}
            />

            <ConfirmDialog
                open={deletingAttribute !== null}
                onClose={() => setDeletingAttribute(null)}
                onConfirm={() => {
                    if (deletingAttribute) {
                        send(
                            attributeRoutes.destroy({
                                category: category.id,
                                attribute: deletingAttribute.id,
                            }),
                            undefined,
                            () => setDeletingAttribute(null),
                        );
                    }
                }}
                title={t('catalog.common.deleteTitle', {
                    name: deletingAttribute
                        ? localizedLabel(deletingAttribute, locale)
                        : '',
                })}
                description={t('catalog.attributes.deleteBody')}
                confirmLabel={t('common.delete')}
                destructive
                loading={pending}
            />
        </>
    );
}

CategoryShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
