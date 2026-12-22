import { useForm } from '@inertiajs/react';
import { useId } from 'react';
import { Button, Dialog, FormField, Input, Select } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { BilingualNameFields } from './BilingualNameFields';
import { CategoryIcon } from './CategoryIcon';
import { categoryIconNames } from './categoryIcons';
import { localizedRoute } from './useCatalogRequest';

export type NamedItemInitial = {
    name_bn: string;
    name_en: string;
    slug: string;
    icon: string | null;
};

export type NamedItemDialogProps = {
    open: boolean;
    onClose: () => void;
    /** `create` hides the slug (it is generated); `edit` shows it. */
    mode: 'create' | 'edit';
    title: string;
    /** Wayfinder route for the write (`store()` or `update(...)`). */
    route: { url: string; method: 'post' | 'put' };
    initial?: NamedItemInitial;
};

const blank: NamedItemInitial = {
    name_bn: '',
    name_en: '',
    slug: '',
    icon: null,
};

/**
 * Create / edit form for a category or subcategory: Bangla and English names
 * (both required), optional icon and, when editing, the slug. The form is
 * mounted only while open, so it always starts from `initial`.
 */
export function NamedItemDialog(props: NamedItemDialogProps) {
    return props.open ? <NamedItemForm {...props} /> : null;
}

function NamedItemForm({
    onClose,
    mode,
    title,
    route,
    initial = blank,
}: NamedItemDialogProps) {
    const t = useT();
    const { locale } = useLocale();
    const formId = useId();
    const form = useForm({
        name_bn: initial.name_bn,
        name_en: initial.name_en,
        slug: initial.slug,
        icon: initial.icon ?? '',
    });

    const submit = () => {
        const target = localizedRoute(route, locale);

        form.transform((data) => ({
            ...data,
            slug: mode === 'edit' && data.slug !== '' ? data.slug : undefined,
            icon: data.icon === '' ? null : data.icon,
        }));
        form.submit(target.method, target.url, {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={title}
            size="md"
            dismissible={!form.processing}
            footer={
                <>
                    <Button
                        variant="outline"
                        onClick={onClose}
                        disabled={form.processing}
                    >
                        {t('common.cancel')}
                    </Button>
                    <Button
                        type="submit"
                        form={formId}
                        loading={form.processing}
                    >
                        {t('common.save')}
                    </Button>
                </>
            }
        >
            <form
                id={formId}
                noValidate
                className="space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
            >
                <BilingualNameFields
                    nameBn={form.data.name_bn}
                    nameEn={form.data.name_en}
                    onChange={(field, value) => form.setData(field, value)}
                    errors={form.errors}
                    autoFocus
                />

                <FormField
                    label={t('catalog.common.icon')}
                    error={form.errors.icon}
                    optional
                >
                    {(control) => (
                        <div className="flex items-center gap-3">
                            <span className="flex size-11 shrink-0 items-center justify-center rounded-control bg-brand-50 text-brand-700">
                                <CategoryIcon name={form.data.icon} />
                            </span>
                            <Select
                                {...control}
                                name="icon"
                                wrapperClassName="flex-1"
                                value={form.data.icon}
                                onChange={(event) =>
                                    form.setData('icon', event.target.value)
                                }
                            >
                                <option value="">
                                    {t('catalog.common.noIcon')}
                                </option>
                                {categoryIconNames.map((name) => (
                                    <option key={name} value={name}>
                                        {t(`catalog.icon.${name}`)}
                                    </option>
                                ))}
                            </Select>
                        </div>
                    )}
                </FormField>

                {mode === 'edit' ? (
                    <FormField
                        label={t('catalog.common.slug')}
                        error={form.errors.slug}
                        helper={t('catalog.common.slugWarning')}
                    >
                        <Input
                            name="slug"
                            dir="ltr"
                            value={form.data.slug}
                            autoComplete="off"
                            onChange={(event) =>
                                form.setData('slug', event.target.value)
                            }
                        />
                    </FormField>
                ) : (
                    <p className="text-sm text-ink-muted">
                        {t('catalog.common.slugAuto')}
                    </p>
                )}
            </form>
        </Dialog>
    );
}
