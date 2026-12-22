import { Checkbox } from '@/components/ui/Checkbox';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Select } from '@/components/ui/Select';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import type { AttributeDefinition } from '@/types/seller-property';
import { optionLabel, optionValue } from './form-helpers';

export type AttributeFieldsProps = {
    definitions: AttributeDefinition[];
    values: Record<string, string | boolean>;
    errors: Record<string, string | undefined>;
    onChange: (id: number, value: string | boolean) => void;
};

/**
 * Category-driven fields from the attribute definitions
 * (`text | number | select | boolean`).
 */
export function AttributeFields({
    definitions,
    values,
    errors,
    onChange,
}: AttributeFieldsProps) {
    const t = useT();
    const { locale } = useLocale();

    if (definitions.length === 0) {
        return null;
    }

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            {definitions.map((definition) => {
                const label =
                    locale === 'en' ? definition.label_en : definition.label_bn;
                const value = values[definition.id];
                const error = errors[`attributes.${definition.id}`];

                if (definition.type === 'boolean') {
                    return (
                        <div key={definition.id} className="sm:col-span-2">
                            <Checkbox
                                label={label}
                                checked={value === true || value === '1'}
                                invalid={Boolean(error)}
                                onChange={(event) =>
                                    onChange(
                                        definition.id,
                                        event.target.checked,
                                    )
                                }
                            />
                            {error ? (
                                <p
                                    role="alert"
                                    className="text-sm font-medium text-danger-fg"
                                >
                                    {error}
                                </p>
                            ) : null}
                        </div>
                    );
                }

                return (
                    <FormField
                        key={definition.id}
                        label={label}
                        required={definition.is_required}
                        optional={!definition.is_required}
                        error={error}
                    >
                        {definition.type === 'select' ? (
                            <Select
                                value={typeof value === 'string' ? value : ''}
                                onChange={(event) =>
                                    onChange(definition.id, event.target.value)
                                }
                            >
                                <option value="">
                                    {t('properties.location.choose')}
                                </option>
                                {(definition.options ?? []).map((option) => (
                                    <option
                                        key={optionValue(option)}
                                        value={optionValue(option)}
                                    >
                                        {optionLabel(option, locale)}
                                    </option>
                                ))}
                            </Select>
                        ) : (
                            <Input
                                value={typeof value === 'string' ? value : ''}
                                inputMode={
                                    definition.type === 'text'
                                        ? 'text'
                                        : 'numeric'
                                }
                                maxLength={255}
                                onChange={(event) =>
                                    onChange(definition.id, event.target.value)
                                }
                            />
                        )}
                    </FormField>
                );
            })}
        </div>
    );
}
