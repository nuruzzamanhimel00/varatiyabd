import { useForm } from '@inertiajs/react';
import { useId } from 'react';
import { Button, Dialog, FormField, Input, Select } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { BilingualNameFields } from './BilingualNameFields';
import { localizedName } from './types';
import type { LocationLevel, LocationRow, ReferenceRow } from './types';
import { localizedRoute } from './useCatalogRequest';

export type LocationDialogProps = {
    open: boolean;
    onClose: () => void;
    level: LocationLevel;
    /** Parent row id (omitted for divisions); sent on create only. */
    parentId: number | null;
    /** Cities of the parent district, for the optional city link. */
    cities: ReferenceRow[];
    /** Wayfinder route for the write (`store()` or `update(...)`). */
    route: { url: string; method: 'post' | 'put' };
    /** Present when editing. */
    row?: LocationRow;
};

/**
 * Add / edit one location row of any level. Bangla and English names are both
 * required; cities and areas take optional coordinates, upazilas and areas an
 * optional city. The slug is generated on create and editable afterwards.
 */
export function LocationDialog(props: LocationDialogProps) {
    return props.open ? <LocationForm {...props} /> : null;
}

function LocationForm({
    onClose,
    level,
    parentId,
    cities,
    route,
    row,
}: LocationDialogProps) {
    const t = useT();
    const { locale } = useLocale();
    const formId = useId();
    const editing = row !== undefined;
    const hasCoordinates = level === 'city' || level === 'area';
    const hasCity = level === 'upazila' || level === 'area';

    const form = useForm({
        level,
        parent_id: parentId === null ? '' : String(parentId),
        name_bn: row?.name_bn ?? '',
        name_en: row?.name_en ?? '',
        slug: row?.slug ?? '',
        latitude:
            row?.latitude === null || row === undefined
                ? ''
                : String(row.latitude),
        longitude:
            row?.longitude === null || row === undefined
                ? ''
                : String(row.longitude),
        city_id:
            row?.city_id === null || row === undefined
                ? ''
                : String(row.city_id),
    });

    const submit = () => {
        const target = localizedRoute(route, locale);

        form.transform((data) => ({
            name_bn: data.name_bn,
            name_en: data.name_en,
            slug: editing && data.slug !== '' ? data.slug : undefined,
            ...(editing
                ? {}
                : {
                      level: data.level,
                      parent_id:
                          data.parent_id === '' ? undefined : data.parent_id,
                  }),
            ...(hasCoordinates
                ? {
                      latitude: data.latitude === '' ? null : data.latitude,
                      longitude: data.longitude === '' ? null : data.longitude,
                  }
                : {}),
            ...(hasCity
                ? { city_id: data.city_id === '' ? null : data.city_id }
                : {}),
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
            title={t(
                editing
                    ? 'catalog.locations.editTitle'
                    : 'catalog.locations.addTitle',
                {
                    level: t(`catalog.locations.level.${level}`),
                },
            )}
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
                {form.errors.parent_id || form.errors.level ? (
                    <p
                        role="alert"
                        className="text-sm font-medium text-danger-fg"
                    >
                        {form.errors.parent_id ?? form.errors.level}
                    </p>
                ) : null}

                <BilingualNameFields
                    nameBn={form.data.name_bn}
                    nameEn={form.data.name_en}
                    onChange={(field, value) => form.setData(field, value)}
                    errors={form.errors}
                    autoFocus
                />

                {hasCity ? (
                    <FormField
                        label={t('catalog.locations.city')}
                        error={form.errors.city_id}
                        optional
                    >
                        <Select
                            name="city_id"
                            value={form.data.city_id}
                            onChange={(event) =>
                                form.setData('city_id', event.target.value)
                            }
                        >
                            <option value="">
                                {t('catalog.locations.noCity')}
                            </option>
                            {cities.map((city) => (
                                <option key={city.id} value={city.id}>
                                    {localizedName(city, locale)}
                                </option>
                            ))}
                        </Select>
                    </FormField>
                ) : null}

                {hasCoordinates ? (
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            label={t('catalog.locations.latitude')}
                            error={form.errors.latitude}
                            helper={t('catalog.locations.latitudeHelp')}
                            optional
                        >
                            <Input
                                name="latitude"
                                dir="ltr"
                                inputMode="decimal"
                                value={form.data.latitude}
                                autoComplete="off"
                                onChange={(event) =>
                                    form.setData('latitude', event.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label={t('catalog.locations.longitude')}
                            error={form.errors.longitude}
                            helper={t('catalog.locations.longitudeHelp')}
                            optional
                        >
                            <Input
                                name="longitude"
                                dir="ltr"
                                inputMode="decimal"
                                value={form.data.longitude}
                                autoComplete="off"
                                onChange={(event) =>
                                    form.setData(
                                        'longitude',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                    </div>
                ) : null}

                {editing ? (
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
