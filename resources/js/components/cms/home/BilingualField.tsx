import { FormField, Input, Textarea } from '@/components/ui';
import { useT } from '@/hooks/useT';
import type { Bilingual } from '@/types/home';

export type BilingualFieldProps = {
    /** Error key and id base, e.g. `items.0.title`; the controls get `-bn` and `-en`. */
    name: string;
    label: string;
    value: Bilingual;
    onChange: (value: Bilingual) => void;
    errors: Record<string, string>;
    maxLength: number;
    required?: boolean;
    multiline?: boolean;
};

/** Element id of the control for a server error key (`items.0.title.bn`). */
export const homeFieldId = (key: string): string =>
    `home-${key.replace(/\./g, '-')}`;

/** One text in Bangla and English, side by side on wide screens. */
export function BilingualField({
    name,
    label,
    value,
    onChange,
    errors,
    maxLength,
    required = false,
    multiline = false,
}: BilingualFieldProps) {
    const t = useT();

    return (
        <div className="grid gap-4 md:grid-cols-2">
            {(['bn', 'en'] as const).map((locale) => {
                const control = {
                    lang: locale,
                    maxLength,
                    value: value[locale],
                    onChange: (event: { target: { value: string } }) =>
                        onChange({ ...value, [locale]: event.target.value }),
                };

                return (
                    <FormField
                        key={locale}
                        id={homeFieldId(`${name}.${locale}`)}
                        label={t(`home.admin.label.${locale}`, { label })}
                        error={errors[`${name}.${locale}`]}
                        required={required && locale === 'bn'}
                    >
                        {multiline ? (
                            <Textarea rows={3} {...control} />
                        ) : (
                            <Input {...control} />
                        )}
                    </FormField>
                );
            })}
        </div>
    );
}
