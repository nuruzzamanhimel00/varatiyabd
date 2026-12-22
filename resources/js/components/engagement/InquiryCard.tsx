import { ImageOff, MessageSquareText, Phone } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { Button } from '@/components/ui/Button';
import { Select } from '@/components/ui/Select';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import type { InquiryRow, InquiryStatus, InquiryTab } from '@/types/engagement';
import { InquiryStatusBadge } from './InquiryStatusBadge';

/** What an owner may move an inquiry to (never back to "new"). */
const OWNER_STATUSES: readonly InquiryStatus[] = [
    'contacted',
    'interested',
    'not_interested',
    'completed',
    'closed',
];

export type InquiryCardProps = {
    inquiry: InquiryRow;
    tab: InquiryTab;
    /** True while a status change for this row is in flight. */
    saving: boolean;
    onChangeStatus: (inquiry: InquiryRow, status: InquiryStatus) => void;
    onClose: (inquiry: InquiryRow) => void;
};

/**
 * One inbox row. Shows the listing, the other person's NAME (never phone or
 * email), how they got in touch and the status. Owners can update the status;
 * senders can close their own inquiry.
 */
export function InquiryCard({
    inquiry,
    tab,
    saving,
    onChangeStatus,
    onClose,
}: InquiryCardProps) {
    const t = useT();
    const { locale } = useLocale();
    const { property } = inquiry;
    const received = tab === 'received';
    const TypeIcon =
        inquiry.contact_type === 'form' ? MessageSquareText : Phone;

    return (
        <li className="rounded-card border border-line bg-surface p-4 shadow-card sm:p-5">
            <div className="flex gap-4">
                <div className="size-20 shrink-0 overflow-hidden rounded-control bg-surface-sunken sm:size-24">
                    {property.thumb_url ? (
                        <img
                            src={property.thumb_url}
                            alt=""
                            width={96}
                            height={96}
                            loading="lazy"
                            decoding="async"
                            className="size-full object-cover"
                        />
                    ) : (
                        <div className="flex size-full items-center justify-center text-ink-muted">
                            <ImageOff aria-hidden="true" className="size-6" />
                        </div>
                    )}
                </div>
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-start justify-between gap-2">
                        <h3 className="min-w-0 text-lg leading-7 font-semibold text-ink">
                            {property.slug ? (
                                <AppLink
                                    href={`${publicNav.properties}/${property.slug}`}
                                    className="underline-offset-4 hover:underline"
                                >
                                    {property.title}
                                </AppLink>
                            ) : (
                                property.title
                            )}
                        </h3>
                        <InquiryStatusBadge status={inquiry.status} />
                    </div>
                    {!property.available ? (
                        <p className="mt-0.5 text-sm text-warning-fg">
                            {t('engagement.inquiries.unavailable')}
                        </p>
                    ) : null}
                    <p className="mt-1 text-base text-ink">
                        {received
                            ? t('engagement.inquiries.from', {
                                  name: inquiry.counterpart_name,
                              })
                            : t('engagement.inquiries.to', {
                                  name: inquiry.counterpart_name,
                              })}
                    </p>
                    <p className="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-muted">
                        <span className="inline-flex items-center gap-1.5">
                            <TypeIcon aria-hidden="true" className="size-4" />
                            {t(
                                `engagement.inquiries.type.${inquiry.contact_type}`,
                            )}
                        </span>
                        {inquiry.created_at ? (
                            <time dateTime={inquiry.created_at}>
                                {t('engagement.inquiries.sentOn', {
                                    date: formatDate(
                                        inquiry.created_at,
                                        locale,
                                    ),
                                })}
                            </time>
                        ) : null}
                    </p>
                </div>
            </div>

            {inquiry.contact_type === 'form' ? (
                <div className="mt-4 rounded-control bg-surface-muted p-3">
                    <p className="text-sm font-medium text-ink-muted">
                        {t('engagement.inquiries.messageLabel')}
                    </p>
                    <p className="mt-1 text-base break-words whitespace-pre-line text-ink">
                        {inquiry.message}
                    </p>
                </div>
            ) : received ? (
                <p className="mt-4 text-sm text-ink-muted">
                    {t('engagement.inquiries.noMessage')}
                </p>
            ) : null}

            {received ? (
                <div className="mt-4 max-w-xs">
                    <label
                        htmlFor={`inquiry-status-${inquiry.id}`}
                        className="mb-1 block text-sm font-medium text-ink"
                    >
                        {saving
                            ? t('engagement.inquiries.statusSaving')
                            : t('engagement.inquiries.statusLabel')}
                    </label>
                    <Select
                        id={`inquiry-status-${inquiry.id}`}
                        value={inquiry.status}
                        disabled={saving}
                        onChange={(event) =>
                            onChangeStatus(
                                inquiry,
                                event.target.value as InquiryStatus,
                            )
                        }
                    >
                        {inquiry.status === 'new' ||
                        inquiry.status === 'viewed' ? (
                            <option value={inquiry.status} disabled>
                                {t(
                                    `engagement.inquiry.status.${inquiry.status}`,
                                )}
                            </option>
                        ) : null}
                        {OWNER_STATUSES.map((status) => (
                            <option key={status} value={status}>
                                {t(`engagement.inquiry.status.${status}`)}
                            </option>
                        ))}
                    </Select>
                </div>
            ) : inquiry.can_close ? (
                <div className="mt-4">
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => onClose(inquiry)}
                    >
                        {t('engagement.inquiries.close')}
                    </Button>
                </div>
            ) : null}
        </li>
    );
}
