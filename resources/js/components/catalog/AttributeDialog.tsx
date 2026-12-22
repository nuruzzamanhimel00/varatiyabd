import { useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useId } from 'react';
import {
    Button,
    Checkbox,
    Dialog,
    FormField,
    Input,
    Select,
} from '@/components/ui';
import { FieldGroup } from '@/components/ui/FormField';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { BilingualNameFields } from './BilingualNameFields';
import { localizedName } from './types';
import type {
    AttributeOption,
    AttributeRow,
    AttributeType,
    SubcategoryRow,
} from './types';
import { localizedRoute } from './useCatalogRequest';

const attributeTypes: AttributeType[] = ['text', 'number', 'select', 'boolean'];

export type AttributeDialogProps = {
    open: boolean;
    onClose: () => void;
    /** Wayfinder route for the write (`store(...)` or `update(...)`). */
    route: { url: string; method: 'post' | 'put' };
    /** Present when editing; the key cannot be changed afterwards. */
    attribute?: AttributeRow;
    /** The category's subcategories, offered as an optional scope. */
    subcategories?: SubcategoryRow[];
};

/**
 * Create / edit an attribute definition (a custom field the property form
 * renders for the category). Types: text, number, select (with an options
 * editor) and boolean. Mounted only while open.
 */
export function AttributeDialog(props: AttributeDialogProps) {
    return props.open ? <AttributeForm {...props} /> : null;
}

function AttributeForm({
    onClose,
    route,
    attribute,
    subcategories = [],
}: AttributeDialogProps) {
    const t = useT();
    const { locale } = useLocale();
    const formId = useId();
    const editing = attribute !== undefined;
    const form = useForm<{
        key: string;
        label_bn: string;
        label_en: string;
        type: AttributeType;
        options: AttributeOption[];
        is_required: boolean;
        is_filterable: boolean;
        subcategory_ids: number[];
    }>({
        key: attribute?.key ?? '',
        label_bn: attribute?.label_bn ?? '',
        label_en: attribute?.label_en ?? '',
        type: attribute?.type ?? 'text',
        options: attribute?.options ?? [],
        is_required: attribute?.is_required ?? false,
        is_filterable: attribute?.is_filterable ?? false,
        subcategory_ids: attribute?.subcategory_ids ?? [],
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = () => {
        const target = localizedRoute(route, locale);

        form.transform((data) => ({
            ...data,
            key: editing ? undefined : data.key,
            options: data.type === 'select' ? data.options : undefined,
        }));
        form.submit(target.method, target.url, {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    const setOption = (
        index: number,
        field: keyof AttributeOption,
        value: string,
    ) =>
        form.setData(
            'options',
            form.data.options.map((option, position) =>
                position === index ? { ...option, [field]: value } : option,
            ),
        );

    return (
        <Dialog
            open
            onClose={onClose}
            title={
                editing
                    ? t('catalog.attributes.editTitle')
                    : t('catalog.attributes.addTitle')
            }
            size="lg"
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
                <FormField
                    label={t('catalog.attributes.key')}
                    helper={
                        editing
                            ? t('catalog.attributes.keyLocked')
                            : t('catalog.attributes.keyHelp')
                    }
                    error={errors.key}
                    required={!editing}
                >
                    <Input
                        name="key"
                        dir="ltr"
                        value={form.data.key}
                        readOnly={editing}
                        maxLength={80}
                        autoComplete="off"
                        autoCapitalize="none"
                        spellCheck={false}
                        data-autofocus={editing ? undefined : true}
                        onChange={(event) =>
                            form.setData('key', event.target.value)
                        }
                    />
                </FormField>

                <BilingualNameFields
                    nameBn={form.data.label_bn}
                    nameEn={form.data.label_en}
                    names={{ bn: 'label_bn', en: 'label_en' }}
                    labelBn={t('catalog.attributes.labelBn')}
                    labelEn={t('catalog.attributes.labelEn')}
                    onChange={(field, value) =>
                        form.setData(
                            field === 'name_bn' ? 'label_bn' : 'label_en',
                            value,
                        )
                    }
                    errors={{
                        name_bn: errors.label_bn,
                        name_en: errors.label_en,
                    }}
                />

                <FormField
                    label={t('catalog.attributes.type')}
                    error={errors.type}
                    required
                >
                    <Select
                        name="type"
                        value={form.data.type}
                        onChange={(event) =>
                            form.setData(
                                'type',
                                event.target.value as AttributeType,
                            )
                        }
                    >
                        {attributeTypes.map((type) => (
                            <option key={type} value={type}>
                                {t(`catalog.attributes.type.${type}`)}
                            </option>
                        ))}
                    </Select>
                </FormField>

                {form.data.type === 'select' ? (
                    <fieldset className="space-y-3 rounded-card border border-line p-4">
                        <legend className="px-1 text-sm font-semibold text-ink">
                            {t('catalog.attributes.options')}
                        </legend>
                        {errors.options ? (
                            <p
                                role="alert"
                                className="text-sm font-medium text-danger-fg"
                            >
                                {errors.options}
                            </p>
                        ) : null}
                        {form.data.options.length === 0 ? (
                            <p className="text-sm text-ink-muted">
                                {t('catalog.attributes.noOptions')}
                            </p>
                        ) : null}
                        {form.data.options.map((option, index) => (
                            <div
                                key={index}
                                className="grid gap-3 rounded-control bg-surface-muted p-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-start"
                            >
                                <FormField
                                    label={t('catalog.attributes.optionValue')}
                                    error={errors[`options.${index}.value`]}
                                    required
                                >
                                    <Input
                                        dir="ltr"
                                        value={option.value}
                                        maxLength={60}
                                        autoComplete="off"
                                        autoCapitalize="none"
                                        onChange={(event) =>
                                            setOption(
                                                index,
                                                'value',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                                <FormField
                                    label={t('catalog.attributes.optionBn')}
                                    error={errors[`options.${index}.label_bn`]}
                                    required
                                >
                                    <Input
                                        lang="bn"
                                        value={option.label_bn}
                                        maxLength={120}
                                        autoComplete="off"
                                        onChange={(event) =>
                                            setOption(
                                                index,
                                                'label_bn',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                                <FormField
                                    label={t('catalog.attributes.optionEn')}
                                    error={errors[`options.${index}.label_en`]}
                                    required
                                >
                                    <Input
                                        lang="en"
                                        value={option.label_en}
                                        maxLength={120}
                                        autoComplete="off"
                                        onChange={(event) =>
                                            setOption(
                                                index,
                                                'label_en',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="sm:mt-7"
                                    aria-label={t(
                                        'catalog.attributes.removeOption',
                                        { number: index + 1 },
                                    )}
                                    onClick={() =>
                                        form.setData(
                                            'options',
                                            form.data.options.filter(
                                                (_, position) =>
                                                    position !== index,
                                            ),
                                        )
                                    }
                                >
                                    <Trash2
                                        aria-hidden="true"
                                        className="size-5"
                                    />
                                </Button>
                            </div>
                        ))}
                        <Button
                            variant="outline"
                            size="sm"
                            leadingIcon={
                                <Plus aria-hidden="true" className="size-4" />
                            }
                            onClick={() =>
                                form.setData('options', [
                                    ...form.data.options,
                                    { value: '', label_bn: '', label_en: '' },
                                ])
                            }
                        >
                            {t('catalog.attributes.addOption')}
                        </Button>
                    </fieldset>
                ) : null}

                {subcategories.length > 0 ? (
                    <FieldGroup
                        legend={t('catalog.attributes.scope')}
                        helper={t('catalog.attributes.scopeHelp')}
                        error={errors.subcategory_ids}
                    >
                        <div className="grid gap-x-6 sm:grid-cols-2">
                            {subcategories.map((subcategory) => (
                                <Checkbox
                                    key={subcategory.id}
                                    label={localizedName(subcategory, locale)}
                                    checked={form.data.subcategory_ids.includes(
                                        subcategory.id,
                                    )}
                                    onChange={(event) =>
                                        form.setData(
                                            'subcategory_ids',
                                            event.target.checked
                                                ? [
                                                      ...form.data
                                                          .subcategory_ids,
                                                      subcategory.id,
                                                  ]
                                                : form.data.subcategory_ids.filter(
                                                      (id) =>
                                                          id !== subcategory.id,
                                                  ),
                                        )
                                    }
                                />
                            ))}
                        </div>
                    </FieldGroup>
                ) : null}

                <div className="grid gap-x-6 sm:grid-cols-2">
                    <Checkbox
                        label={t('catalog.attributes.required')}
                        checked={form.data.is_required}
                        onChange={(event) =>
                            form.setData('is_required', event.target.checked)
                        }
                    />
                    <Checkbox
                        label={t('catalog.attributes.filterable')}
                        checked={form.data.is_filterable}
                        onChange={(event) =>
                            form.setData('is_filterable', event.target.checked)
                        }
                    />
                </div>
            </form>
        </Dialog>
    );
}
