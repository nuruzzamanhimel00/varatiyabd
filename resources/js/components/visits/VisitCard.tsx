import { CalendarClock, ImageOff, Phone } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import type { VisitAction, VisitRow, VisitTab } from '@/types/visits';
import { formatVisitDate, formatVisitTime } from './visitFormat';
import { VisitStatusBadge } from './VisitStatusBadge';

export type VisitCardProps = {
    visit: VisitRow;
    tab: VisitTab;
    /** True while an action for this row is in flight. */
    busy: boolean;
    onAction: (visit: VisitRow, action: VisitAction) => void;
};

/**
 * One request. Shows the listing, the other person's NAME, the requested
 * (and any suggested) date and time, and the buttons the server allows.
 * The other person's phone number only appears once the visit is accepted;
 * before that a note says so. Email is never shown.
 */
export function VisitCard({ visit, tab, busy, onAction }: VisitCardProps) {
    const t = useT();
    const { locale } = useLocale();
    const { property } = visit;
    const received = tab === 'received';
    const accepted = visit.status === 'accepted';
    const buttons = (
        [
            ['accept', 'primary'],
            ['accept_reschedule', 'primary'],
            ['reschedule', 'outline'],
            ['reject', 'outline'],
            ['complete', 'primary'],
            ['cancel', 'outline'],
        ] as const
    ).filter(([action]) => visit.actions[action]);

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
                        <VisitStatusBadge status={visit.status} />
                    </div>
                    {!property.available ? (
                        <p className="mt-0.5 text-sm text-warning-fg">
                            {t('visits.card.unavailable')}
                        </p>
                    ) : null}
                    <p className="mt-1 text-base text-ink">
                        {received
                            ? t('visits.card.from', {
                                  name: visit.counterpart_name,
                              })
                            : t('visits.card.to', {
                                  name: visit.counterpart_name,
                              })}
                    </p>
                    <p className="mt-1 flex items-start gap-2 text-base font-medium text-ink">
                        <CalendarClock
                            aria-hidden="true"
                            className="mt-1 size-5 shrink-0 text-brand-600"
                        />
                        <span>
                            {formatVisitDate(visit.preferred_date, locale)}
                            {', '}
                            {formatVisitTime(visit.preferred_time, locale)}
                        </span>
                    </p>
                </div>
            </div>

            {visit.status === 'rescheduled' &&
            visit.suggested_date &&
            visit.suggested_time ? (
                <Alert tone="info" className="mt-4">
                    <p className="font-medium">
                        {received
                            ? t('visits.card.suggestedWaiting')
                            : t('visits.card.suggestedBuyer', {
                                  name: visit.counterpart_name,
                              })}
                    </p>
                    <p>
                        {formatVisitDate(visit.suggested_date, locale)}
                        {', '}
                        {formatVisitTime(visit.suggested_time, locale)}
                    </p>
                </Alert>
            ) : null}

            {visit.message ? (
                <div className="mt-4 rounded-control bg-surface-muted p-3">
                    <p className="text-sm font-medium text-ink-muted">
                        {received
                            ? t('visits.card.buyerMessage')
                            : t('visits.card.yourMessage')}
                    </p>
                    <p className="mt-1 text-base break-words whitespace-pre-line text-ink">
                        {visit.message}
                    </p>
                </div>
            ) : null}

            {visit.seller_note ? (
                <div className="mt-3 rounded-control bg-surface-muted p-3">
                    <p className="text-sm font-medium text-ink-muted">
                        {received
                            ? t('visits.card.yourNote')
                            : t('visits.card.ownerNote')}
                    </p>
                    <p className="mt-1 text-base break-words whitespace-pre-line text-ink">
                        {visit.seller_note}
                    </p>
                </div>
            ) : null}

            {accepted && visit.counterpart_phone ? (
                <p className="mt-3 flex flex-wrap items-center gap-x-2 text-base text-ink">
                    <Phone
                        aria-hidden="true"
                        className="size-4 text-brand-600"
                    />
                    <span className="text-ink-muted">
                        {received
                            ? t('visits.card.buyerPhone')
                            : t('visits.card.ownerPhone')}
                    </span>
                    <a
                        href={`tel:${visit.counterpart_phone}`}
                        className="inline-flex min-h-11 items-center font-semibold text-brand-700 tabular-nums underline-offset-4 hover:underline"
                    >
                        {localizeDigits(visit.counterpart_phone, locale)}
                    </a>
                </p>
            ) : null}

            {!accepted &&
            visit.status !== 'rejected' &&
            visit.status !== 'cancelled' &&
            visit.status !== 'completed' ? (
                <p className="mt-3 text-sm text-ink-muted">
                    {received
                        ? visit.shared_phone
                            ? t('visits.card.phoneAfterAcceptShared')
                            : t('visits.card.phoneAfterAcceptNone')
                        : t('visits.card.phoneAfterAcceptOwner')}
                </p>
            ) : null}

            {buttons.length > 0 ? (
                <div className="mt-4 flex flex-wrap gap-2">
                    {buttons.map(([action, variant]) => (
                        <Button
                            key={action}
                            size="sm"
                            variant={variant}
                            disabled={busy}
                            onClick={() => onAction(visit, action)}
                        >
                            {t(`visits.action.${action}`)}
                        </Button>
                    ))}
                </div>
            ) : null}
            {received &&
            visit.status === 'accepted' &&
            !visit.actions.complete ? (
                <p className="mt-3 text-sm text-ink-muted">
                    {t('visits.card.completeLater')}
                </p>
            ) : null}
        </li>
    );
}
