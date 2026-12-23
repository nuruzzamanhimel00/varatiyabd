import { router, useForm, usePage } from '@inertiajs/react';
import {
    Archive,
    ArchiveRestore,
    BadgeCheck,
    Eye,
    EyeOff,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { LocationCascade } from '@/components/catalog/LocationCascade';
import type { LocationCascadeValue } from '@/components/catalog/LocationCascade';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { DuplicateList } from '@/components/places/DuplicateList';
import {
    PlaceFormFields,
    placeFieldIds,
} from '@/components/places/PlaceFormFields';
import type { PlaceFieldName } from '@/components/places/PlaceFormFields';
import { PlaceStatusBadge } from '@/components/places/PlaceStatusBadge';
import { placeName } from '@/components/places/placeName';
import { usePlaceDuplicates } from '@/components/places/usePlaceDuplicates';
import { PageTitle } from '@/components/PageTitle';
import { ErrorSummary } from '@/components/support/ErrorSummary';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { Card, CardBody } from '@/components/ui/Card';
import { Checkbox } from '@/components/ui/Checkbox';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { Dialog } from '@/components/ui/Dialog';
import { FormField } from '@/components/ui/FormField';
import { Select } from '@/components/ui/Select';
import { Textarea } from '@/components/ui/Textarea';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import {
    archive,
    index,
    reject,
    restore,
    store,
    update,
    verify,
    visibility,
} from '@/routes/admin/places';
import type {
    CoordinateBounds,
    PlaceDuplicate,
    PlaceFormValues,
} from '@/types/places';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    place: PlaceFormValues | null;
    duplicates: PlaceDuplicate[];
    categories: string[];
    sources: string[];
    bounds: CoordinateBounds;
}>;

type FormData = {
    name_bn: string;
    name_en: string;
    category: string;
    address: string;
    latitude: string;
    longitude: string;
    division_id: number | null;
    district_id: number | null;
    upazila_id: number | null;
    area_id: number | null;
    source: string;
    source_note: string;
    is_public: boolean;
    confirm_duplicate: boolean;
};

export default function PlaceForm() {
    const { place } = usePage<Props>().props;

    // A saved place returns new props, which remounts the form with clean values.
    return (
        <PlaceEditor key={`${place?.id ?? 'new'}:${place?.updated_at ?? ''}`} />
    );
}

function PlaceEditor() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const {
        place,
        duplicates,
        categories,
        sources,
        bounds,
        errors: pageErrors,
    } = usePage<Props>().props;
    const isNew = place === null;
    const [busy, setBusy] = useState(false);
    const [rejecting, setRejecting] = useState(false);
    const [reason, setReason] = useState('');
    const [archiving, setArchiving] = useState(false);
    const [confirmVerifyDuplicate, setConfirmVerifyDuplicate] = useState(false);

    const form = useForm<FormData>({
        name_bn: place?.name_bn ?? '',
        name_en: place?.name_en ?? '',
        category: place?.category ?? '',
        address: place?.address ?? '',
        latitude: place ? String(place.latitude) : '',
        longitude: place ? String(place.longitude) : '',
        division_id: place?.division_id ?? null,
        district_id: place?.district_id ?? null,
        upazila_id: place?.upazila_id ?? null,
        area_id: place?.area_id ?? null,
        source: 'manual',
        source_note: place?.source_note ?? '',
        is_public: place?.is_public ?? true,
        confirm_duplicate: false,
    });

    const errors = form.errors as Record<string, string>;
    const found = usePlaceDuplicates(form.data, duplicates, place?.id ?? null);

    const set = <K extends keyof FormData>(key: K, value: FormData[K]) => {
        form.setData((data) => ({ ...data, [key]: value }));
        form.clearErrors(key as never);
    };

    const location: LocationCascadeValue = {
        division_id: form.data.division_id,
        district_id: form.data.district_id,
        city_id: null,
        upazila_id: form.data.upazila_id,
        area_id: form.data.area_id,
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            source: isNew ? data.source : undefined,
        }));

        if (isNew) {
            form.post(localize(store.url()));
        } else {
            form.put(localize(update.url(place.id)), { preserveScroll: true });
        }
    };

    const act = (
        url: string,
        data: Record<string, string | boolean> = {},
        onDone?: () => void,
    ) => {
        setBusy(true);
        router.patch(localize(url), data, {
            preserveScroll: true,
            onFinish: () => {
                setBusy(false);
                onDone?.();
            },
        });
    };

    const heading = isNew
        ? t('places.form.newTitle')
        : t('places.form.editTitle', { name: placeName(place, locale) });
    const needsConfirm = found.length > 0;
    const status = place?.status;
    const queueError =
        pageErrors.status ?? pageErrors.confirm_duplicate ?? pageErrors.reason;

    const actions: ReactNode =
        place && status ? (
            <div className="flex flex-wrap items-center gap-2">
                {status === 'pending' || status === 'rejected' ? (
                    <Button
                        leadingIcon={
                            <BadgeCheck aria-hidden="true" className="size-5" />
                        }
                        loading={busy}
                        onClick={() =>
                            needsConfirm
                                ? setConfirmVerifyDuplicate(true)
                                : act(verify.url(place.id))
                        }
                    >
                        {t('places.action.verify')}
                    </Button>
                ) : null}
                {status === 'pending' ? (
                    <Button
                        variant="outline"
                        leadingIcon={
                            <X aria-hidden="true" className="size-5" />
                        }
                        onClick={() => setRejecting(true)}
                    >
                        {t('places.action.reject')}
                    </Button>
                ) : null}
                {status === 'verified' ? (
                    <Button
                        variant="outline"
                        loading={busy}
                        leadingIcon={
                            place.is_public ? (
                                <EyeOff aria-hidden="true" className="size-5" />
                            ) : (
                                <Eye aria-hidden="true" className="size-5" />
                            )
                        }
                        onClick={() =>
                            act(visibility.url(place.id), {
                                is_public: !place.is_public,
                            })
                        }
                    >
                        {place.is_public
                            ? t('places.action.hide')
                            : t('places.action.show')}
                    </Button>
                ) : null}
                {status === 'archived' ? (
                    <Button
                        variant="outline"
                        loading={busy}
                        leadingIcon={
                            <ArchiveRestore
                                aria-hidden="true"
                                className="size-5"
                            />
                        }
                        onClick={() => act(restore.url(place.id))}
                    >
                        {t('places.action.restore')}
                    </Button>
                ) : (
                    <Button
                        variant="outline"
                        leadingIcon={
                            <Archive aria-hidden="true" className="size-5" />
                        }
                        onClick={() => setArchiving(true)}
                    >
                        {t('places.action.archive')}
                    </Button>
                )}
            </div>
        ) : null;

    return (
        <>
            <PageTitle title={heading} />
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center text-base text-brand-700 underline-offset-4 hover:underline"
                >
                    {t('places.back')}
                </AppLink>

                <div className="mt-2 flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                        <h1 className="text-2xl font-semibold break-words text-ink sm:text-3xl">
                            {heading}
                        </h1>
                        {place ? (
                            <p className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-muted">
                                <PlaceStatusBadge status={place.status} />
                                <span>
                                    {t(`places.source.${place.source}`)}
                                </span>
                                {!place.is_public ? (
                                    <span>{t('places.hiddenFromPublic')}</span>
                                ) : null}
                                {place.submitted_by ? (
                                    <span>
                                        {t('places.submittedBy', {
                                            name: place.submitted_by,
                                        })}
                                    </span>
                                ) : null}
                            </p>
                        ) : null}
                    </div>
                    {actions}
                </div>

                {queueError ? (
                    <Alert tone="danger" className="mt-4">
                        {queueError}
                    </Alert>
                ) : null}

                {place?.status === 'rejected' && place.rejection_reason ? (
                    <Alert tone="danger" className="mt-4">
                        {t('places.rejectedBecause', {
                            reason: place.rejection_reason,
                        })}
                    </Alert>
                ) : null}

                {place?.submitter_note ? (
                    <Alert
                        tone="info"
                        className="mt-4"
                        title={t('places.submitterNote')}
                    >
                        {place.submitter_note}
                    </Alert>
                ) : null}

                <div className="mt-4">
                    <DuplicateList duplicates={found} />
                </div>

                <form
                    onSubmit={submit}
                    noValidate
                    aria-busy={form.processing}
                    className="mt-6 space-y-6"
                >
                    <ErrorSummary
                        errors={errors}
                        fields={{
                            name_bn: {
                                id: placeFieldIds.name_bn,
                                label: t('places.field.nameBn'),
                            },
                            name_en: {
                                id: placeFieldIds.name_en,
                                label: t('places.field.nameEn'),
                            },
                            category: {
                                id: placeFieldIds.category,
                                label: t('places.field.category'),
                            },
                            address: {
                                id: placeFieldIds.address,
                                label: t('places.field.address'),
                            },
                            confirm_duplicate: {
                                id: 'place-confirm-duplicate',
                                label: t('places.duplicates.confirm'),
                            },
                        }}
                    />

                    <Card>
                        <CardBody>
                            <PlaceFormFields
                                values={form.data}
                                errors={errors}
                                categories={categories}
                                bounds={bounds}
                                onChange={(field: PlaceFieldName, value) =>
                                    set(field, value)
                                }
                            />
                        </CardBody>
                    </Card>

                    <Card as="section" aria-labelledby="place-area-title">
                        <CardBody className="space-y-4">
                            <h2
                                id="place-area-title"
                                className="text-xl font-semibold text-ink"
                            >
                                {t('places.form.areaTitle')}
                            </h2>
                            <p className="text-sm text-ink-muted">
                                {t('places.form.areaHint')}
                            </p>
                            <LocationCascade
                                value={location}
                                maxLevel="area"
                                onChange={(next) => {
                                    form.setData((data) => ({
                                        ...data,
                                        division_id: next.division_id,
                                        district_id: next.district_id,
                                        upazila_id: next.upazila_id,
                                        area_id: next.area_id,
                                    }));
                                }}
                                errors={{
                                    district_id: errors.district_id,
                                    upazila_id: errors.upazila_id,
                                    area_id: errors.area_id,
                                }}
                            />
                        </CardBody>
                    </Card>

                    <Card as="section" aria-labelledby="place-source-title">
                        <CardBody className="space-y-4">
                            <h2
                                id="place-source-title"
                                className="text-xl font-semibold text-ink"
                            >
                                {t('places.form.sourceTitle')}
                            </h2>
                            {isNew ? (
                                <FormField
                                    id="place-source"
                                    label={t('places.field.source')}
                                    required
                                    error={errors.source}
                                    helper={t('places.field.sourceHelper')}
                                >
                                    <Select
                                        name="source"
                                        value={form.data.source}
                                        onChange={(event) =>
                                            set('source', event.target.value)
                                        }
                                    >
                                        {sources.map((source) => (
                                            <option key={source} value={source}>
                                                {t(`places.source.${source}`)}
                                            </option>
                                        ))}
                                    </Select>
                                </FormField>
                            ) : null}
                            <FormField
                                id="place-source-note"
                                label={t('places.field.sourceNote')}
                                optional
                                error={errors.source_note}
                                helper={t('places.field.sourceNoteHelper')}
                            >
                                <Textarea
                                    name="source_note"
                                    rows={3}
                                    maxLength={1000}
                                    value={form.data.source_note}
                                    onChange={(event) =>
                                        set('source_note', event.target.value)
                                    }
                                />
                            </FormField>
                            <Checkbox
                                label={t('places.field.isPublic')}
                                description={t('places.field.isPublicHelper')}
                                checked={form.data.is_public}
                                onChange={(event) =>
                                    set('is_public', event.target.checked)
                                }
                            />
                            {isNew && needsConfirm ? (
                                <Checkbox
                                    id="place-confirm-duplicate"
                                    label={t('places.duplicates.confirm')}
                                    invalid={Boolean(errors.confirm_duplicate)}
                                    checked={form.data.confirm_duplicate}
                                    onChange={(event) =>
                                        set(
                                            'confirm_duplicate',
                                            event.target.checked,
                                        )
                                    }
                                />
                            ) : null}
                        </CardBody>
                    </Card>

                    <div className="flex flex-wrap items-center gap-3">
                        <Button type="submit" loading={form.processing}>
                            {isNew ? t('places.form.create') : t('common.save')}
                        </Button>
                        {isNew ? (
                            <p className="text-sm text-ink-muted">
                                {t('places.form.createHint')}
                            </p>
                        ) : null}
                    </div>
                </form>
            </div>

            <Dialog
                open={rejecting}
                onClose={() => setRejecting(false)}
                title={t('places.reject.title')}
                size="md"
                dismissible={!busy}
                footer={
                    <>
                        <Button
                            variant="outline"
                            onClick={() => setRejecting(false)}
                        >
                            {t('common.cancel')}
                        </Button>
                        <Button
                            variant="danger"
                            loading={busy}
                            disabled={reason.trim().length < 3}
                            onClick={() => {
                                if (place) {
                                    act(
                                        reject.url(place.id),
                                        { reason },
                                        () => {
                                            setRejecting(false);
                                            setReason('');
                                        },
                                    );
                                }
                            }}
                        >
                            {t('places.action.reject')}
                        </Button>
                    </>
                }
            >
                <FormField
                    id="place-reject-reason"
                    label={t('places.reject.reason')}
                    helper={t('places.reject.helper')}
                >
                    <Textarea
                        rows={3}
                        maxLength={500}
                        data-autofocus
                        value={reason}
                        onChange={(event) => setReason(event.target.value)}
                    />
                </FormField>
            </Dialog>

            <ConfirmDialog
                open={archiving}
                onClose={() => setArchiving(false)}
                title={t('places.archive.title')}
                description={t('places.archive.body')}
                confirmLabel={t('places.action.archive')}
                destructive
                loading={busy}
                onConfirm={() => {
                    if (place) {
                        act(archive.url(place.id), {}, () =>
                            setArchiving(false),
                        );
                    }
                }}
            />

            <ConfirmDialog
                open={confirmVerifyDuplicate}
                onClose={() => setConfirmVerifyDuplicate(false)}
                title={t('places.duplicates.verifyTitle')}
                description={t('places.duplicates.verifyBody')}
                confirmLabel={t('places.duplicates.verifyAnyway')}
                loading={busy}
                onConfirm={() => {
                    if (place) {
                        act(
                            verify.url(place.id),
                            { confirm_duplicate: true },
                            () => setConfirmVerifyDuplicate(false),
                        );
                    }
                }}
            />
        </>
    );
}

PlaceForm.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
