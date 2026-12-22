import { Info, TriangleAlert } from 'lucide-react';
import type { ReactNode } from 'react';
import { LocationPicker } from '@/components/map/LocationPicker';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { Checkbox } from '@/components/ui/Checkbox';
import { FieldGroup, FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Select } from '@/components/ui/Select';
import { Textarea } from '@/components/ui/Textarea';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatTaka } from '@/lib/format';
import type {
    PropertyFormData,
    PropertyFormPageProps,
} from '@/types/seller-property';
import { AttributeFields } from './AttributeFields';
import { ImageManager } from './ImageManager';
import { LocationFields } from './LocationFields';
import {
    attributesFor,
    categoryOf,
    parseCoordinate,
    pickName,
    pruneAttributes,
} from './form-helpers';

export type StepContext = {
    data: PropertyFormData;
    setData: <K extends keyof PropertyFormData>(
        key: K,
        value: PropertyFormData[K],
    ) => void;
    errors: Partial<Record<string, string>>;
    /** Rented/unavailable listings cannot change the re-review fields. */
    lockKeyFields: boolean;
    page: PropertyFormPageProps;
};

function Section({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <section className="space-y-5">
            <div>
                <h2 className="text-xl font-semibold text-ink">{title}</h2>
                {description ? (
                    <p className="mt-1 text-base text-ink-muted">
                        {description}
                    </p>
                ) : null}
            </div>
            {children}
        </section>
    );
}

function NumberField({
    ctx,
    name,
    label,
    helper,
    required,
    disabled,
}: {
    ctx: StepContext;
    name: Extract<keyof PropertyFormData, string>;
    label: string;
    helper?: string;
    required?: boolean;
    disabled?: boolean;
}) {
    const raw: unknown = ctx.data[name];
    const value =
        typeof raw === 'string' || typeof raw === 'number' ? String(raw) : '';

    return (
        <FormField
            label={label}
            helper={helper}
            error={ctx.errors[name]}
            required={required}
            optional={!required}
        >
            <Input
                name={name}
                inputMode="numeric"
                autoComplete="off"
                disabled={disabled}
                value={value}
                onChange={(event) =>
                    ctx.setData(name, event.target.value as never)
                }
            />
        </FormField>
    );
}

export function BasicsStep(ctx: StepContext) {
    const t = useT();
    const { locale } = useLocale();
    const { data, errors, page } = ctx;
    const category = categoryOf(page.categories, data.category_id);

    return (
        <Section
            title={t('properties.steps.basics')}
            description={t('properties.basics.intro')}
        >
            {ctx.lockKeyFields ? (
                <Alert tone="info">
                    {t('properties.form.lockedKeyFields')}
                </Alert>
            ) : null}
            <FormField
                label={t('properties.basics.title')}
                helper={t('properties.basics.titleHelper')}
                error={errors.title}
                required
            >
                <Input
                    name="title"
                    maxLength={160}
                    disabled={ctx.lockKeyFields}
                    value={data.title}
                    onChange={(event) =>
                        ctx.setData('title', event.target.value)
                    }
                />
            </FormField>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField
                    label={t('properties.basics.category')}
                    error={errors.category_id}
                    required
                >
                    <Select
                        name="category_id"
                        disabled={ctx.lockKeyFields}
                        value={data.category_id}
                        onChange={(event) => {
                            ctx.setData('category_id', event.target.value);
                            ctx.setData('subcategory_id', '');
                            ctx.setData('attributes', {});
                        }}
                    >
                        <option value="">
                            {t('properties.location.choose')}
                        </option>
                        {page.categories.map((row) => (
                            <option key={row.id} value={row.id}>
                                {pickName(row, locale)}
                            </option>
                        ))}
                    </Select>
                </FormField>
                <FormField
                    label={t('properties.basics.subcategory')}
                    error={errors.subcategory_id}
                    optional
                >
                    <Select
                        name="subcategory_id"
                        disabled={
                            ctx.lockKeyFields ||
                            !category ||
                            category.subcategories.length === 0
                        }
                        value={data.subcategory_id}
                        onChange={(event) => {
                            ctx.setData('subcategory_id', event.target.value);
                            ctx.setData(
                                'attributes',
                                pruneAttributes(
                                    category,
                                    event.target.value,
                                    data.attributes,
                                ),
                            );
                        }}
                    >
                        <option value="">
                            {t('properties.location.choose')}
                        </option>
                        {(category?.subcategories ?? []).map((row) => (
                            <option key={row.id} value={row.id}>
                                {pickName(row, locale)}
                            </option>
                        ))}
                    </Select>
                </FormField>
            </div>
            <FormField
                label={t('properties.basics.description')}
                helper={t('properties.basics.descriptionHelper')}
                error={errors.description}
                required
            >
                <Textarea
                    name="description"
                    rows={7}
                    maxLength={5000}
                    disabled={ctx.lockKeyFields}
                    value={data.description}
                    onChange={(event) =>
                        ctx.setData('description', event.target.value)
                    }
                />
            </FormField>
        </Section>
    );
}

export function DetailsStep(ctx: StepContext) {
    const t = useT();
    const { locale } = useLocale();
    const { data, errors, page } = ctx;
    const category = categoryOf(page.categories, data.category_id);
    const categoryAttributes = attributesFor(category, data.subcategory_id);

    return (
        <Section
            title={t('properties.steps.details')}
            description={t('properties.details.intro')}
        >
            <div className="grid gap-4 sm:grid-cols-2">
                <NumberField
                    ctx={ctx}
                    name="size_sqft"
                    label={t('properties.details.size')}
                    helper={t('properties.details.sizeHelper')}
                    disabled={ctx.lockKeyFields}
                />
                <FormField
                    label={t('properties.details.availableFrom')}
                    error={errors.available_from}
                    optional
                >
                    <Input
                        type="date"
                        name="available_from"
                        value={data.available_from}
                        onChange={(event) =>
                            ctx.setData('available_from', event.target.value)
                        }
                    />
                </FormField>
                <NumberField
                    ctx={ctx}
                    name="bedrooms"
                    label={t('properties.details.bedrooms')}
                />
                <NumberField
                    ctx={ctx}
                    name="bathrooms"
                    label={t('properties.details.bathrooms')}
                />
                <NumberField
                    ctx={ctx}
                    name="balcony"
                    label={t('properties.details.balcony')}
                />
                <NumberField
                    ctx={ctx}
                    name="floor_number"
                    label={t('properties.details.floor')}
                />
                <NumberField
                    ctx={ctx}
                    name="total_floors"
                    label={t('properties.details.totalFloors')}
                />
                <FormField
                    label={t('properties.details.furnishing')}
                    error={errors.furnishing}
                    optional
                >
                    <Select
                        name="furnishing"
                        value={data.furnishing}
                        onChange={(event) =>
                            ctx.setData('furnishing', event.target.value)
                        }
                    >
                        <option value="">
                            {t('properties.location.choose')}
                        </option>
                        {page.options.furnishing.map((value) => (
                            <option key={value} value={value}>
                                {t(`properties.furnishing.${value}`)}
                            </option>
                        ))}
                    </Select>
                </FormField>
                <FormField
                    label={t('properties.details.tenantType')}
                    error={errors.tenant_type}
                    optional
                >
                    <Select
                        name="tenant_type"
                        value={data.tenant_type}
                        onChange={(event) =>
                            ctx.setData('tenant_type', event.target.value)
                        }
                    >
                        <option value="">
                            {t('properties.location.choose')}
                        </option>
                        {page.options.tenant_type.map((value) => (
                            <option key={value} value={value}>
                                {t(`properties.tenantType.${value}`)}
                            </option>
                        ))}
                    </Select>
                </FormField>
            </div>
            <FieldGroup legend={t('properties.details.facilities')}>
                <div className="flex flex-wrap gap-x-8">
                    <Checkbox
                        label={t('properties.details.parking')}
                        checked={data.has_parking}
                        onChange={(event) =>
                            ctx.setData('has_parking', event.target.checked)
                        }
                    />
                    <Checkbox
                        label={t('properties.details.lift')}
                        checked={data.has_lift}
                        onChange={(event) =>
                            ctx.setData('has_lift', event.target.checked)
                        }
                    />
                </div>
            </FieldGroup>

            {category && categoryAttributes.length > 0 ? (
                <div className="space-y-3 border-t border-line pt-5">
                    <h3 className="text-lg font-semibold text-ink">
                        {t('properties.details.categoryFields', {
                            category: pickName(category, locale),
                        })}
                    </h3>
                    <AttributeFields
                        definitions={categoryAttributes}
                        values={data.attributes}
                        errors={errors}
                        onChange={(id, value) =>
                            ctx.setData('attributes', {
                                ...data.attributes,
                                [id]: value,
                            })
                        }
                    />
                </div>
            ) : null}
        </Section>
    );
}

export function PricingStep(ctx: StepContext) {
    const t = useT();

    return (
        <Section
            title={t('properties.steps.pricing')}
            description={t('properties.pricing.intro')}
        >
            <div className="grid gap-4 sm:grid-cols-2">
                <NumberField
                    ctx={ctx}
                    name="monthly_rent"
                    label={t('properties.pricing.rent')}
                    helper={t('properties.pricing.rentHelper')}
                    required
                    disabled={ctx.lockKeyFields}
                />
                <NumberField
                    ctx={ctx}
                    name="advance_rent"
                    label={t('properties.pricing.advance')}
                />
                <NumberField
                    ctx={ctx}
                    name="security_deposit"
                    label={t('properties.pricing.deposit')}
                />
                <NumberField
                    ctx={ctx}
                    name="service_charge"
                    label={t('properties.pricing.serviceCharge')}
                />
                <NumberField
                    ctx={ctx}
                    name="utility_bill"
                    label={t('properties.pricing.utilityBill')}
                />
                <NumberField
                    ctx={ctx}
                    name="other_charges"
                    label={t('properties.pricing.otherCharges')}
                />
            </div>
            <p className="flex items-start gap-2 text-sm text-ink-muted">
                <Info aria-hidden="true" className="mt-0.5 size-4 shrink-0" />
                {t('properties.pricing.honesty')}
            </p>
        </Section>
    );
}

export function LocationStep(ctx: StepContext) {
    const t = useT();
    const { data, errors, page } = ctx;

    return (
        <Section
            title={t('properties.steps.location')}
            description={t('properties.location.intro')}
        >
            <LocationFields
                values={{
                    division_id: data.division_id,
                    district_id: data.district_id,
                    city_id: data.city_id,
                    upazila_id: data.upazila_id,
                    area_id: data.area_id,
                }}
                initial={page.locations}
                disabled={ctx.lockKeyFields}
                errors={{
                    division_id: errors.division_id,
                    district_id: errors.district_id,
                    city_id: errors.city_id,
                    upazila_id: errors.upazila_id,
                    area_id: errors.area_id,
                }}
                onChange={(patch) => {
                    for (const [key, value] of Object.entries(patch)) {
                        ctx.setData(
                            key as keyof PropertyFormData,
                            value as never,
                        );
                    }
                }}
            />
            <FormField
                label={t('properties.location.road')}
                error={errors.road_address}
                optional
            >
                <Input
                    name="road_address"
                    maxLength={255}
                    value={data.road_address}
                    onChange={(event) =>
                        ctx.setData('road_address', event.target.value)
                    }
                />
            </FormField>
            <FormField
                label={t('properties.location.fullAddress')}
                helper={t('properties.location.fullAddressHelper')}
                error={errors.full_address}
                required
            >
                <Textarea
                    name="full_address"
                    rows={3}
                    maxLength={1000}
                    value={data.full_address}
                    onChange={(event) =>
                        ctx.setData('full_address', event.target.value)
                    }
                />
            </FormField>
            <div className="space-y-2">
                <h3 className="text-lg font-semibold text-ink">
                    {t('properties.location.pin')}
                </h3>
                <LocationPicker
                    latitude={parseCoordinate(data.latitude)}
                    longitude={parseCoordinate(data.longitude)}
                    bounds={page.bounds}
                    disabled={ctx.lockKeyFields}
                    latitudeError={errors.latitude}
                    longitudeError={errors.longitude}
                    onChange={(lat, lng) => {
                        ctx.setData('latitude', String(lat));
                        ctx.setData('longitude', String(lng));
                    }}
                />
            </div>
        </Section>
    );
}

export function ContactStep(ctx: StepContext) {
    const t = useT();
    const { data, errors } = ctx;

    return (
        <Section
            title={t('properties.steps.contact')}
            description={t('properties.contact.intro')}
        >
            <Alert tone="info">{t('properties.contact.privacy')}</Alert>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField
                    label={t('properties.contact.phone')}
                    helper={t('properties.contact.phoneHelper')}
                    error={errors.contact_phone}
                    optional
                >
                    <Input
                        type="tel"
                        name="contact_phone"
                        inputMode="tel"
                        autoComplete="tel"
                        value={data.contact_phone}
                        onChange={(event) =>
                            ctx.setData('contact_phone', event.target.value)
                        }
                    />
                </FormField>
                <FormField
                    label={t('properties.contact.whatsapp')}
                    error={errors.whatsapp_number}
                    optional
                >
                    <Input
                        type="tel"
                        name="whatsapp_number"
                        inputMode="tel"
                        autoComplete="off"
                        value={data.whatsapp_number}
                        onChange={(event) =>
                            ctx.setData('whatsapp_number', event.target.value)
                        }
                    />
                </FormField>
            </div>
            <Checkbox
                label={t('properties.contact.showPhone')}
                description={t('properties.contact.showPhoneHelper')}
                checked={data.show_phone}
                onChange={(event) =>
                    ctx.setData('show_phone', event.target.checked)
                }
            />
        </Section>
    );
}

export function PhotosStep({
    ctx,
    propertyId,
    onSaveDraft,
    saving,
}: {
    ctx: StepContext;
    propertyId: number | null;
    onSaveDraft: () => void;
    saving: boolean;
}) {
    const t = useT();
    const { page, errors } = ctx;
    const editable = !['pending', 'archived', 'expired'].includes(page.status);
    const photoError =
        errors.images ?? errors['blockers.images'] ?? errors['blockers.cover'];

    return (
        <Section
            title={t('properties.steps.photos')}
            description={t('properties.photos.intro')}
        >
            {photoError ? <Alert tone="danger">{photoError}</Alert> : null}
            {propertyId === null ? (
                <Alert
                    tone="info"
                    title={t('properties.photos.saveFirstTitle')}
                >
                    <p>{t('properties.photos.saveFirstBody')}</p>
                    <div className="mt-3">
                        <Button onClick={onSaveDraft} loading={saving}>
                            {t('properties.form.saveDraftAndPhotos')}
                        </Button>
                    </div>
                </Alert>
            ) : (
                <ImageManager
                    propertyId={propertyId}
                    images={page.images}
                    limits={page.limits}
                    editable={editable}
                />
            )}
        </Section>
    );
}

export function ReviewStep({
    ctx,
    propertyId,
}: {
    ctx: StepContext;
    propertyId: number | null;
}) {
    const t = useT();
    const { locale } = useLocale();
    const { data, page } = ctx;
    const category = categoryOf(page.categories, data.category_id);
    const missingRequired = attributesFor(category, data.subcategory_id).filter(
        (definition) =>
            definition.is_required &&
            (data.attributes[definition.id] === undefined ||
                data.attributes[definition.id] === ''),
    );

    const checks: Array<{ ok: boolean; label: string }> = [
        {
            ok: page.images.length > 0,
            label: t('properties.review.checkPhotos'),
        },
        {
            ok: page.images.some((image) => image.is_cover),
            label: t('properties.review.checkCover'),
        },
        {
            ok:
                parseCoordinate(data.latitude) !== null &&
                parseCoordinate(data.longitude) !== null,
            label: t('properties.review.checkLocation'),
        },
        {
            ok: missingRequired.length === 0,
            label: t('properties.review.checkAttributes'),
        },
    ];

    const reviewLabels = Array.from(
        new Set(
            page.reapproval_fields.map((field) => {
                if (field === 'category_id' || field === 'subcategory_id') {
                    return 'category';
                }

                if (field === 'road_address' || field === 'full_address') {
                    return 'address';
                }

                if (field === 'contact_phone' || field === 'whatsapp_number') {
                    return 'contact';
                }

                return field.endsWith('_id') ||
                    field === 'latitude' ||
                    field === 'longitude'
                    ? 'location'
                    : field;
            }),
        ),
    );
    const approved = page.status === 'approved';

    return (
        <Section
            title={t('properties.steps.review')}
            description={t('properties.review.intro')}
        >
            <dl className="grid gap-3 rounded-card border border-line bg-surface p-4 sm:grid-cols-2">
                <div>
                    <dt className="text-sm text-ink-muted">
                        {t('properties.basics.title')}
                    </dt>
                    <dd className="font-medium text-ink">
                        {data.title || '—'}
                    </dd>
                </div>
                <div>
                    <dt className="text-sm text-ink-muted">
                        {t('properties.pricing.rent')}
                    </dt>
                    <dd className="font-medium text-ink">
                        {data.monthly_rent !== '' &&
                        !Number.isNaN(Number(data.monthly_rent))
                            ? formatTaka(Number(data.monthly_rent), locale)
                            : '—'}
                    </dd>
                </div>
                <div>
                    <dt className="text-sm text-ink-muted">
                        {t('properties.basics.category')}
                    </dt>
                    <dd className="font-medium text-ink">
                        {category ? pickName(category, locale) : '—'}
                    </dd>
                </div>
                <div>
                    <dt className="text-sm text-ink-muted">
                        {t('properties.location.fullAddress')}
                    </dt>
                    <dd className="font-medium text-ink">
                        {data.full_address || '—'}
                    </dd>
                </div>
            </dl>

            <div>
                <h3 className="mb-2 text-lg font-semibold text-ink">
                    {t('properties.review.checklist')}
                </h3>
                <ul className="space-y-2">
                    {checks.map((check) => (
                        <li
                            key={check.label}
                            className="flex items-start gap-2 text-base"
                        >
                            {check.ok ? (
                                <span
                                    aria-hidden="true"
                                    className="mt-0.5 text-success-fg"
                                >
                                    ✓
                                </span>
                            ) : (
                                <TriangleAlert
                                    aria-hidden="true"
                                    className="mt-1 size-4 shrink-0 text-warning-fg"
                                />
                            )}
                            <span
                                className={
                                    check.ok
                                        ? 'text-ink'
                                        : 'font-medium text-warning-fg'
                                }
                            >
                                {check.label}
                                <span className="sr-only">
                                    {' '}
                                    {check.ok
                                        ? t('properties.review.done')
                                        : t('properties.review.missing')}
                                </span>
                            </span>
                        </li>
                    ))}
                </ul>
            </div>

            {propertyId === null ? (
                <Alert tone="info">{t('properties.review.saveFirst')}</Alert>
            ) : null}

            {approved ? (
                <Alert
                    tone="warning"
                    title={t('properties.review.reapprovalTitle')}
                >
                    <p>{t('properties.review.reapprovalBody')}</p>
                    <ul className="mt-2 list-disc ps-5">
                        {reviewLabels.map((field) => (
                            <li key={field}>
                                {t(`properties.fields.${field}`)}
                            </li>
                        ))}
                    </ul>
                </Alert>
            ) : null}
        </Section>
    );
}
