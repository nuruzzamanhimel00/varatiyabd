import { Button, FormField, Select, Spinner } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import { categories } from '@/routes/reference';
import { localizedName } from './types';
import type { AttributeOption, AttributeType } from './types';
import { useReferenceList } from './useReferenceList';

export type CategoryReference = {
    id: number;
    slug: string;
    icon: string | null;
    name_bn: string;
    name_en: string;
    subcategories: Array<{
        id: number;
        category_id: number;
        slug: string;
        name_bn: string;
        name_en: string;
    }>;
    attributes: Array<{
        id: number;
        key: string;
        label_bn: string;
        label_en: string;
        type: AttributeType;
        options: AttributeOption[] | null;
        is_required: boolean;
        is_filterable: boolean;
    }>;
};

export type CategorySelectValue = {
    category_id: number | null;
    subcategory_id: number | null;
};

export type CategorySelectProps = {
    value: CategorySelectValue;
    /** Changing the category clears the subcategory. */
    onChange: (next: CategorySelectValue) => void;
    required?: boolean;
    /** Hide the subcategory select (e.g. for a search filter). */
    hideSubcategory?: boolean;
    errors?: Partial<Record<keyof CategorySelectValue, string>>;
    disabled?: boolean;
    className?: string;
};

/**
 * Category and subcategory selects fed by `reference.categories`. Both labels
 * follow the locale; loading, empty and error (with retry) states included.
 *
 *   <CategorySelect value={pick} onChange={setPick} required />
 */
export function CategorySelect({
    value,
    onChange,
    required = false,
    hideSubcategory = false,
    errors = {},
    disabled = false,
    className,
}: CategorySelectProps) {
    const t = useT();
    const { locale } = useLocale();
    const { options, status, retry } = useReferenceList<CategoryReference>(
        categories.url(),
    );

    const selected = options.find(
        (category) => category.id === value.category_id,
    );
    const subcategories = selected?.subcategories ?? [];
    const loading = status === 'loading';
    const failed = status === 'error';

    return (
        <div
            className={cn(
                'grid gap-4',
                !hideSubcategory && 'sm:grid-cols-2',
                className,
            )}
        >
            <div className="space-y-1.5">
                <FormField
                    label={t('catalog.select.category')}
                    required={required}
                    error={errors.category_id}
                >
                    {(controlProps) => (
                        <div className="relative">
                            <Select
                                {...controlProps}
                                name="category_id"
                                value={
                                    value.category_id === null
                                        ? ''
                                        : String(value.category_id)
                                }
                                invalid={Boolean(errors.category_id) || failed}
                                aria-busy={loading || undefined}
                                disabled={disabled || loading || failed}
                                onChange={(event) =>
                                    onChange({
                                        category_id:
                                            event.target.value === ''
                                                ? null
                                                : Number(event.target.value),
                                        subcategory_id: null,
                                    })
                                }
                            >
                                <option value="">
                                    {loading
                                        ? t('common.loading')
                                        : t(
                                              'catalog.select.categoryPlaceholder',
                                          )}
                                </option>
                                {options.map((category) => (
                                    <option
                                        key={category.id}
                                        value={category.id}
                                    >
                                        {localizedName(category, locale)}
                                    </option>
                                ))}
                            </Select>
                            {loading ? (
                                <span className="pointer-events-none absolute top-1/2 right-10 -translate-y-1/2">
                                    <Spinner size="sm" label={false} />
                                </span>
                            ) : null}
                        </div>
                    )}
                </FormField>
                {failed ? (
                    <div
                        role="alert"
                        className="flex flex-wrap items-center gap-2 text-sm text-danger-fg"
                    >
                        <span>{t('catalog.select.error')}</span>
                        <Button size="sm" variant="outline" onClick={retry}>
                            {t('common.retry')}
                        </Button>
                    </div>
                ) : null}
            </div>

            {hideSubcategory ? null : (
                <FormField
                    label={t('catalog.select.subcategory')}
                    error={errors.subcategory_id}
                    helper={
                        selected && subcategories.length === 0
                            ? t('catalog.select.noSubcategories')
                            : undefined
                    }
                >
                    <Select
                        name="subcategory_id"
                        value={
                            value.subcategory_id === null
                                ? ''
                                : String(value.subcategory_id)
                        }
                        invalid={Boolean(errors.subcategory_id)}
                        disabled={
                            disabled ||
                            selected === undefined ||
                            subcategories.length === 0
                        }
                        onChange={(event) =>
                            onChange({
                                ...value,
                                subcategory_id:
                                    event.target.value === ''
                                        ? null
                                        : Number(event.target.value),
                            })
                        }
                    >
                        <option value="">
                            {t('catalog.select.subcategoryPlaceholder')}
                        </option>
                        {subcategories.map((subcategory) => (
                            <option key={subcategory.id} value={subcategory.id}>
                                {localizedName(subcategory, locale)}
                            </option>
                        ))}
                    </Select>
                </FormField>
            )}
        </div>
    );
}
