import { FormField, Input } from '@/components/ui';
import { useT } from '@/hooks/useT';

export type BilingualNameFieldsProps = {
    nameBn: string;
    nameEn: string;
    onChange: (field: 'name_bn' | 'name_en', value: string) => void;
    errors: { name_bn?: string; name_en?: string };
    /** Override the labels (e.g. "Label" instead of "Name"). */
    labelBn?: string;
    labelEn?: string;
    /** Field names sent to the server (defaults `name_bn`, `name_en`). */
    names?: { bn: string; en: string };
    autoFocus?: boolean;
};

/** Bangla and English name inputs side by side, both required. */
export function BilingualNameFields({
    nameBn,
    nameEn,
    onChange,
    errors,
    labelBn,
    labelEn,
    names = { bn: 'name_bn', en: 'name_en' },
    autoFocus = false,
}: BilingualNameFieldsProps) {
    const t = useT();

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <FormField
                label={labelBn ?? t('catalog.common.nameBn')}
                error={errors.name_bn}
                required
            >
                <Input
                    name={names.bn}
                    lang="bn"
                    value={nameBn}
                    maxLength={120}
                    autoComplete="off"
                    autoFocus={autoFocus}
                    data-autofocus={autoFocus || undefined}
                    onChange={(event) =>
                        onChange('name_bn', event.target.value)
                    }
                />
            </FormField>
            <FormField
                label={labelEn ?? t('catalog.common.nameEn')}
                error={errors.name_en}
                required
            >
                <Input
                    name={names.en}
                    lang="en"
                    value={nameEn}
                    maxLength={120}
                    autoComplete="off"
                    onChange={(event) =>
                        onChange('name_en', event.target.value)
                    }
                />
            </FormField>
        </div>
    );
}
