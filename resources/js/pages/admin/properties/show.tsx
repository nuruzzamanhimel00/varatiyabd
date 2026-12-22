import { useForm } from '@inertiajs/react';
import { BadgeCheck, Check, MessageSquareWarning, X } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { PageTitle } from '@/components/PageTitle';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { Dialog } from '@/components/ui/Dialog';
import { FormField } from '@/components/ui/FormField';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { Textarea } from '@/components/ui/Textarea';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import {
    formatDate,
    formatNumber,
    formatTaka,
    localizeDigits,
} from '@/lib/format';
import { localizedHref } from '@/lib/locale';
import {
    approve,
    archive,
    index,
    note,
    reject,
    requestChanges,
} from '@/routes/admin/properties';
import type { AdminPropertyShowProps } from '@/types/seller-property';

type Panel = 'approve' | 'reject' | 'changes' | 'archive' | null;

function Fact({ label, value }: { label: string; value: ReactNode }) {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    return (
        <div>
            <dt className="text-sm text-ink-muted">{label}</dt>
            <dd className="font-medium text-ink">{value}</dd>
        </div>
    );
}

function ReasonDialog({
    open,
    onClose,
    title,
    label,
    field,
    action,
    confirmLabel,
}: {
    open: boolean;
    onClose: () => void;
    title: string;
    label: string;
    field: 'reason' | 'message';
    action: string;
    confirmLabel: string;
}) {
    const t = useT();
    const form = useForm<{ reason: string; message: string }>({
        reason: '',
        message: '',
    });

    function submit(): void {
        form.post(action, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onClose();
            },
        });
    }

    return (
        <Dialog
            open={open}
            onClose={onClose}
            title={title}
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
                        onClick={submit}
                        loading={form.processing}
                        disabled={form.data[field].trim().length < 5}
                    >
                        {confirmLabel}
                    </Button>
                </>
            }
        >
            <FormField label={label} error={form.errors[field]} required>
                <Textarea
                    name={field}
                    rows={5}
                    maxLength={1000}
                    value={form.data[field]}
                    onChange={(event) =>
                        form.setData(field, event.target.value)
                    }
                />
            </FormField>
        </Dialog>
    );
}

export default function ReviewProperty({
    property,
    owner,
    history,
    can,
    blockers,
}: AdminPropertyShowProps) {
    const t = useT();
    const { locale } = useLocale();
    const [panel, setPanel] = useState<Panel>(null);
    const [working, setWorking] = useState(false);
    const noteForm = useForm({ note: '' });
    const target = { property: property.id };
    const url = (path: string) => localizedHref(path, locale);
    const blockerMessages = Object.values(blockers);
    const money = (value: number | null) =>
        value === null ? null : formatTaka(value, locale);

    const post = useForm({});
    const actionErrors = Object.values(post.errors as Record<string, string>);

    function run(path: string): void {
        setWorking(true);
        post.post(url(path), {
            preserveScroll: true,
            onFinish: () => {
                setWorking(false);
                setPanel(null);
            },
        });
    }

    return (
        <>
            <PageTitle title={property.title} />
            <div className="space-y-6">
                <AppLink
                    href={index.url()}
                    className="text-sm font-medium text-brand-700 hover:underline"
                >
                    {t('properties.admin.backToQueue')}
                </AppLink>

                <header className="space-y-2">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl font-bold text-ink">
                            {property.title}
                        </h1>
                        <StatusBadge status={property.status} />
                        {property.is_archived ? (
                            <Badge>
                                {t('properties.admin.removedFromOwner')}
                            </Badge>
                        ) : null}
                    </div>
                    <p className="text-sm text-ink-muted">
                        #{formatNumber(property.id, locale)} ·{' '}
                        {[property.category_name, property.subcategory_name]
                            .filter(Boolean)
                            .join(' / ')}
                    </p>
                </header>

                {actionErrors.length > 0 ? (
                    <Alert
                        tone="danger"
                        title={t('properties.admin.actionFailed')}
                    >
                        <ul className="list-disc space-y-1 ps-5">
                            {actionErrors.map((message) => (
                                <li key={message}>{message}</li>
                            ))}
                        </ul>
                    </Alert>
                ) : null}

                {can.approve && blockerMessages.length > 0 ? (
                    <Alert
                        tone="warning"
                        title={t('properties.admin.cannotApprove')}
                    >
                        <ul className="list-disc space-y-1 ps-5">
                            {blockerMessages.map((message) => (
                                <li key={message}>{message}</li>
                            ))}
                        </ul>
                    </Alert>
                ) : null}

                {owner.is_self ? (
                    <Alert tone="info">
                        {t('properties.admin.ownListing')}
                    </Alert>
                ) : null}

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="space-y-6">
                        <section
                            aria-labelledby="photos-heading"
                            className="space-y-3"
                        >
                            <h2
                                id="photos-heading"
                                className="text-lg font-semibold text-ink"
                            >
                                {t('properties.admin.photos', {
                                    count: property.images.length,
                                })}
                            </h2>
                            {property.images.length === 0 ? (
                                <Alert tone="warning">
                                    {t('properties.admin.noPhotos')}
                                </Alert>
                            ) : (
                                <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    {property.images.map((image, position) => (
                                        <li key={image.id} className="relative">
                                            <a
                                                href={image.url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                <img
                                                    src={image.thumb_url}
                                                    alt={t(
                                                        'properties.images.alt',
                                                        {
                                                            position:
                                                                formatNumber(
                                                                    position +
                                                                        1,
                                                                    locale,
                                                                ),
                                                        },
                                                    )}
                                                    loading="lazy"
                                                    className="aspect-4/3 w-full rounded-control object-cover"
                                                />
                                            </a>
                                            {image.is_cover ? (
                                                <Badge
                                                    tone="success"
                                                    className="absolute top-2 left-2"
                                                >
                                                    {t(
                                                        'properties.images.cover',
                                                    )}
                                                </Badge>
                                            ) : null}
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>

                        <section className="space-y-3 rounded-card border border-line bg-surface p-4">
                            <h2 className="text-lg font-semibold text-ink">
                                {t('properties.admin.details')}
                            </h2>
                            <p className="text-base whitespace-pre-line text-ink">
                                {property.description}
                            </p>
                            <dl className="grid gap-3 sm:grid-cols-2">
                                <Fact
                                    label={t('properties.pricing.rent')}
                                    value={money(property.monthly_rent)}
                                />
                                <Fact
                                    label={t('properties.pricing.advance')}
                                    value={money(property.advance_rent)}
                                />
                                <Fact
                                    label={t('properties.pricing.deposit')}
                                    value={money(property.security_deposit)}
                                />
                                <Fact
                                    label={t(
                                        'properties.pricing.serviceCharge',
                                    )}
                                    value={money(property.service_charge)}
                                />
                                <Fact
                                    label={t('properties.pricing.utilityBill')}
                                    value={money(property.utility_bill)}
                                />
                                <Fact
                                    label={t('properties.pricing.otherCharges')}
                                    value={money(property.other_charges)}
                                />
                                <Fact
                                    label={t('properties.details.size')}
                                    value={
                                        property.size_sqft === null
                                            ? null
                                            : formatNumber(
                                                  property.size_sqft,
                                                  locale,
                                              )
                                    }
                                />
                                <Fact
                                    label={t('properties.details.bedrooms')}
                                    value={
                                        property.bedrooms === null
                                            ? null
                                            : formatNumber(
                                                  property.bedrooms,
                                                  locale,
                                              )
                                    }
                                />
                                <Fact
                                    label={t('properties.details.bathrooms')}
                                    value={
                                        property.bathrooms === null
                                            ? null
                                            : formatNumber(
                                                  property.bathrooms,
                                                  locale,
                                              )
                                    }
                                />
                                <Fact
                                    label={t('properties.details.balcony')}
                                    value={
                                        property.balcony === null
                                            ? null
                                            : formatNumber(
                                                  property.balcony,
                                                  locale,
                                              )
                                    }
                                />
                                <Fact
                                    label={t('properties.details.floor')}
                                    value={
                                        property.floor_number === null
                                            ? null
                                            : formatNumber(
                                                  property.floor_number,
                                                  locale,
                                              )
                                    }
                                />
                                <Fact
                                    label={t('properties.details.totalFloors')}
                                    value={
                                        property.total_floors === null
                                            ? null
                                            : formatNumber(
                                                  property.total_floors,
                                                  locale,
                                              )
                                    }
                                />
                                <Fact
                                    label={t('properties.details.furnishing')}
                                    value={
                                        property.furnishing
                                            ? t(
                                                  `properties.furnishing.${property.furnishing}`,
                                              )
                                            : null
                                    }
                                />
                                <Fact
                                    label={t('properties.details.tenantType')}
                                    value={
                                        property.tenant_type
                                            ? t(
                                                  `properties.tenantType.${property.tenant_type}`,
                                              )
                                            : null
                                    }
                                />
                                <Fact
                                    label={t(
                                        'properties.details.availableFrom',
                                    )}
                                    value={
                                        property.available_from
                                            ? formatDate(
                                                  property.available_from,
                                                  locale,
                                              )
                                            : null
                                    }
                                />
                                <Fact
                                    label={t('properties.details.parking')}
                                    value={
                                        property.has_parking
                                            ? t('common.yes')
                                            : null
                                    }
                                />
                                <Fact
                                    label={t('properties.details.lift')}
                                    value={
                                        property.has_lift
                                            ? t('common.yes')
                                            : null
                                    }
                                />
                                {property.attributes.map((attribute) => {
                                    const option = (
                                        attribute.options ?? []
                                    ).find(
                                        (candidate) =>
                                            (typeof candidate === 'string'
                                                ? candidate
                                                : candidate.value) ===
                                            attribute.value,
                                    );
                                    const shown =
                                        attribute.type === 'boolean'
                                            ? attribute.value === '1'
                                                ? t('common.yes')
                                                : t('common.no')
                                            : option &&
                                                typeof option !== 'string'
                                              ? locale === 'en'
                                                  ? option.label_en
                                                  : option.label_bn
                                              : attribute.value;

                                    return (
                                        <Fact
                                            key={attribute.label_en}
                                            label={
                                                locale === 'en'
                                                    ? attribute.label_en
                                                    : attribute.label_bn
                                            }
                                            value={shown}
                                        />
                                    );
                                })}
                            </dl>
                        </section>

                        <section className="space-y-3 rounded-card border border-line bg-surface p-4">
                            <h2 className="text-lg font-semibold text-ink">
                                {t('properties.admin.locationAndContact')}
                            </h2>
                            <dl className="grid gap-3 sm:grid-cols-2">
                                <Fact
                                    label={t('properties.admin.place')}
                                    value={property.location.join(', ')}
                                />
                                <Fact
                                    label={t('properties.location.road')}
                                    value={property.road_address}
                                />
                                <Fact
                                    label={t('properties.location.fullAddress')}
                                    value={property.full_address}
                                />
                                <Fact
                                    label={t('properties.admin.coordinates')}
                                    value={
                                        property.latitude !== null &&
                                        property.longitude !== null ? (
                                            <a
                                                className="text-brand-700 underline"
                                                href={`https://www.openstreetmap.org/?mlat=${property.latitude}&mlon=${property.longitude}#map=17/${property.latitude}/${property.longitude}`}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                {localizeDigits(
                                                    property.latitude,
                                                    locale,
                                                )}
                                                ,{' '}
                                                {localizeDigits(
                                                    property.longitude,
                                                    locale,
                                                )}
                                            </a>
                                        ) : (
                                            t('properties.admin.noCoordinates')
                                        )
                                    }
                                />
                                <Fact
                                    label={t('properties.contact.phone')}
                                    value={property.contact_phone}
                                />
                                <Fact
                                    label={t('properties.contact.whatsapp')}
                                    value={property.whatsapp_number}
                                />
                            </dl>
                        </section>
                    </div>

                    <aside className="space-y-6">
                        <section className="space-y-3 rounded-card border border-line bg-surface p-4">
                            <h2 className="text-lg font-semibold text-ink">
                                {t('properties.admin.ownerTitle')}
                            </h2>
                            <p className="flex flex-wrap items-center gap-2 font-medium text-ink">
                                {owner.name}
                                {owner.is_verified ? (
                                    <Badge
                                        tone="success"
                                        icon={<BadgeCheck aria-hidden="true" />}
                                    >
                                        {t('property.verifiedOwner')}
                                    </Badge>
                                ) : null}
                            </p>
                            <dl className="space-y-2 text-sm">
                                <div className="flex justify-between gap-3">
                                    <dt className="text-ink-muted">
                                        {t('properties.admin.accountStatus')}
                                    </dt>
                                    <dd>
                                        <StatusBadge status={owner.status} />
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-3">
                                    <dt className="text-ink-muted">
                                        {t('properties.admin.listings')}
                                    </dt>
                                    <dd className="font-medium text-ink">
                                        {formatNumber(
                                            owner.listings_count,
                                            locale,
                                        )}
                                    </dd>
                                </div>
                                {owner.joined_at ? (
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-ink-muted">
                                            {t('properties.admin.joined')}
                                        </dt>
                                        <dd className="font-medium text-ink">
                                            {formatDate(
                                                owner.joined_at,
                                                locale,
                                            )}
                                        </dd>
                                    </div>
                                ) : null}
                            </dl>
                        </section>

                        <section className="space-y-3 rounded-card border border-line bg-surface p-4">
                            <h2 className="text-lg font-semibold text-ink">
                                {t('properties.admin.actions')}
                            </h2>
                            {property.rejection_reason ? (
                                <Alert
                                    tone="warning"
                                    title={t('properties.admin.lastReason')}
                                >
                                    {property.rejection_reason}
                                </Alert>
                            ) : null}
                            <div className="flex flex-col gap-2">
                                {can.approve ? (
                                    <Button
                                        onClick={() => setPanel('approve')}
                                        disabled={blockerMessages.length > 0}
                                        leadingIcon={
                                            <Check
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                        }
                                    >
                                        {t('properties.admin.approve')}
                                    </Button>
                                ) : null}
                                {can.requestChanges ? (
                                    <Button
                                        variant="outline"
                                        onClick={() => setPanel('changes')}
                                        leadingIcon={
                                            <MessageSquareWarning
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                        }
                                    >
                                        {t('properties.admin.requestChanges')}
                                    </Button>
                                ) : null}
                                {can.reject ? (
                                    <Button
                                        variant="danger"
                                        onClick={() => setPanel('reject')}
                                        leadingIcon={
                                            <X
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                        }
                                    >
                                        {t('properties.admin.reject')}
                                    </Button>
                                ) : null}
                                {can.adminArchive ? (
                                    <Button
                                        variant="ghost"
                                        onClick={() => setPanel('archive')}
                                    >
                                        {t('properties.admin.archive')}
                                    </Button>
                                ) : null}
                                {!can.approve &&
                                !can.reject &&
                                !can.requestChanges &&
                                !can.adminArchive ? (
                                    <p className="text-sm text-ink-muted">
                                        {t('properties.admin.noActions')}
                                    </p>
                                ) : null}
                            </div>
                        </section>

                        {can.addNote ? (
                            <form
                                className="space-y-3 rounded-card border border-line bg-surface p-4"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    noteForm.post(url(note.url(target)), {
                                        preserveScroll: true,
                                        onSuccess: () => noteForm.reset(),
                                    });
                                }}
                            >
                                <h2 className="text-lg font-semibold text-ink">
                                    {t('properties.admin.noteTitle')}
                                </h2>
                                <FormField
                                    label={t('properties.admin.noteLabel')}
                                    helper={t('properties.admin.noteHelper')}
                                    error={noteForm.errors.note}
                                >
                                    <Textarea
                                        name="note"
                                        rows={3}
                                        maxLength={2000}
                                        value={noteForm.data.note}
                                        onChange={(event) =>
                                            noteForm.setData(
                                                'note',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                                <Button
                                    type="submit"
                                    variant="secondary"
                                    loading={noteForm.processing}
                                    disabled={noteForm.data.note.trim() === ''}
                                >
                                    {t('properties.admin.addNote')}
                                </Button>
                            </form>
                        ) : null}
                    </aside>
                </div>

                <section
                    aria-labelledby="history-heading"
                    className="space-y-3"
                >
                    <h2
                        id="history-heading"
                        className="text-lg font-semibold text-ink"
                    >
                        {t('properties.admin.history')}
                    </h2>
                    {history.length === 0 ? (
                        <p className="text-sm text-ink-muted">
                            {t('properties.admin.noHistory')}
                        </p>
                    ) : (
                        <ol className="space-y-3 border-s-2 border-line ps-4">
                            {history.map((entry) => (
                                <li key={entry.id} className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        {entry.is_internal ? (
                                            <Badge tone="accent">
                                                {t(
                                                    'properties.admin.internalNote',
                                                )}
                                            </Badge>
                                        ) : (
                                            <>
                                                {entry.from_status ? (
                                                    <>
                                                        <StatusBadge
                                                            status={
                                                                entry.from_status
                                                            }
                                                        />
                                                        <span aria-hidden="true">
                                                            →
                                                        </span>
                                                    </>
                                                ) : null}
                                                <StatusBadge
                                                    status={entry.to_status}
                                                />
                                            </>
                                        )}
                                        <span className="text-sm text-ink-muted">
                                            {entry.changed_by ??
                                                t('properties.admin.system')}
                                            {entry.created_at
                                                ? ` · ${formatDate(entry.created_at, locale)}`
                                                : ''}
                                        </span>
                                    </div>
                                    {entry.note ? (
                                        <p className="text-base whitespace-pre-line text-ink">
                                            {entry.note}
                                        </p>
                                    ) : null}
                                </li>
                            ))}
                        </ol>
                    )}
                </section>
            </div>

            <ConfirmDialog
                open={panel === 'approve'}
                onClose={() => setPanel(null)}
                onConfirm={() => run(approve.url(target))}
                loading={working}
                title={t('properties.admin.approveTitle')}
                description={t('properties.admin.approveBody')}
                confirmLabel={t('properties.admin.approve')}
            />
            <ConfirmDialog
                open={panel === 'archive'}
                onClose={() => setPanel(null)}
                onConfirm={() => run(archive.url(target))}
                loading={working}
                destructive
                title={t('properties.admin.archiveTitle')}
                description={t('properties.admin.archiveBody')}
                confirmLabel={t('properties.admin.archive')}
            />
            <ReasonDialog
                open={panel === 'reject'}
                onClose={() => setPanel(null)}
                title={t('properties.admin.rejectTitle')}
                label={t('properties.admin.reasonLabel')}
                field="reason"
                action={url(reject.url(target))}
                confirmLabel={t('properties.admin.reject')}
            />
            <ReasonDialog
                open={panel === 'changes'}
                onClose={() => setPanel(null)}
                title={t('properties.admin.changesTitle')}
                label={t('properties.admin.messageLabel')}
                field="message"
                action={url(requestChanges.url(target))}
                confirmLabel={t('properties.admin.requestChanges')}
            />
        </>
    );
}

ReviewProperty.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
