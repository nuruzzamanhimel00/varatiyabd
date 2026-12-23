import { LocationPicker } from '@/components/map/LocationPicker';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Select } from '@/components/ui/Select';
import { Textarea } from '@/components/ui/Textarea';
import { useT } from '@/hooks/useT';
import type { CoordinateBounds } from '@/types/places';

export type PlaceFieldValues = {
    name_bn: string;
    name_en: string;
    category: string;
    address: string;
    latitude: string;
    longitude: string;
};

export type PlaceFieldName = keyof PlaceFieldValues;

/** Control ids, so an error summary can link to each field. */
export const placeFieldIds = {
    name_bn: 'place-name-bn',
    name_en: 'place-name-en',
    category: 'place-category',
    address: 'place-address',
} as const;

export type PlaceFormFieldsProps = {
    values: PlaceFieldValues;
    errors: Partial<Record<string, string>>;
    categories: string[];
    bounds: CoordinateBounds;
    onChange: (field: PlaceFieldName, value: string) => void;
    disabled?: boolean;
};

function coordinate(value: string): number | null {
    const parsed = Number(value);

    return value.trim() !== '' && Number.isFinite(parsed) ? parsed : null;
}

/**
 * Name, category, address and map point of a place. Shared by the admin form
 * and the member's "suggest a place" form, so both ask the same questions in
 * the same order. At least one of the two names is required (server rule).
 */
export function PlaceFormFields({
    values,
    errors,
    categories,
    bounds,
    onChange,
    disabled,
}: PlaceFormFieldsProps) {
    const t = useT();

    return (
        <div className="space-y-5">
            <div className="grid gap-5 sm:grid-cols-2">
                <FormField
                    id={placeFieldIds.name_bn}
                    label={t('places.field.nameBn')}
                    error={errors.name_bn}
                >
                    <Input
                        name="name_bn"
                        maxLength={190}
                        lang="bn"
                        disabled={disabled}
                        value={values.name_bn}
                        onChange={(event) =>
                            onChange('name_bn', event.target.value)
                        }
                    />
                </FormField>
                <FormField
                    id={placeFieldIds.name_en}
                    label={t('places.field.nameEn')}
                    error={errors.name_en}
                >
                    <Input
                        name="name_en"
                        maxLength={190}
                        lang="en"
                        disabled={disabled}
                        value={values.name_en}
                        onChange={(event) =>
                            onChange('name_en', event.target.value)
                        }
                    />
                </FormField>
            </div>
            <p className="-mt-3 text-sm text-ink-muted">
                {t('places.field.nameHelper')}
            </p>

            <FormField
                id={placeFieldIds.category}
                label={t('places.field.category')}
                required
                error={errors.category}
            >
                <Select
                    name="category"
                    disabled={disabled}
                    value={values.category}
                    onChange={(event) =>
                        onChange('category', event.target.value)
                    }
                >
                    <option value="">{t('places.field.categoryChoose')}</option>
                    {categories.map((category) => (
                        <option key={category} value={category}>
                            {t(`places.category.${category}`)}
                        </option>
                    ))}
                </Select>
            </FormField>

            <FormField
                id={placeFieldIds.address}
                label={t('places.field.address')}
                optional
                error={errors.address}
            >
                <Textarea
                    name="address"
                    rows={2}
                    maxLength={1000}
                    disabled={disabled}
                    value={values.address}
                    onChange={(event) =>
                        onChange('address', event.target.value)
                    }
                />
            </FormField>

            <div className="space-y-2">
                <h2 className="text-lg font-semibold text-ink">
                    {t('places.field.pin')}
                </h2>
                <LocationPicker
                    latitude={coordinate(values.latitude)}
                    longitude={coordinate(values.longitude)}
                    bounds={bounds}
                    disabled={disabled}
                    latitudeError={errors.latitude}
                    longitudeError={errors.longitude}
                    onChange={(lat, lng) => {
                        onChange('latitude', String(lat));
                        onChange('longitude', String(lng));
                    }}
                />
            </div>
        </div>
    );
}
