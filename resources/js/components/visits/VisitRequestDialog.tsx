import { useHttp } from '@inertiajs/react';
import { useEffect, useId, useRef, useState } from 'react';
import {
    readProblem,
    retryMinutes,
} from '@/components/engagement/httpFeedback';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { AppLink } from '@/components/AppLink';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { Checkbox } from '@/components/ui/Checkbox';
import { Dialog } from '@/components/ui/Dialog';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Select } from '@/components/ui/Select';
import { Textarea } from '@/components/ui/Textarea';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { focusFirstInvalidSoon } from '@/lib/a11y';
import { store } from '@/routes/visits';
import type { VisitStoreResponse } from '@/types/visits';
import { dhakaDate, formatVisitTime, visitTimeSlots } from './visitFormat';

const MESSAGE_MAX = 1000;
const WINDOW_DAYS = 30;

export type VisitRequestDialogProps = {
    propertyId: number;
    propertyTitle: string;
    open: boolean;
    onClose: () => void;
    /** Where "see my requests" points after a successful request. */
    myVisitsUrl: string;
};

/**
 * "Request a visit" dialog (SRS 12). Controlled: render it next to a button
 * that toggles `open`; only signed-in, approved users should see that button.
 * States: form / submitting / field errors / server problem / success.
 * The server enforces visibility, the date window, one open request per
 * listing and the hourly limit; this form only guides.
 * Coordination only: it never books, charges or agrees anything.
 */
export function VisitRequestDialog({
    propertyId,
    propertyTitle,
    open,
    onClose,
    myVisitsUrl,
}: VisitRequestDialogProps) {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const form = useHttp<
        {
            preferred_date: string;
            preferred_time: string;
            message: string;
            share_phone: boolean;
            buyer_phone: string;
        },
        VisitStoreResponse
    >({
        preferred_date: '',
        preferred_time: '',
        message: '',
        share_phone: false,
        buyer_phone: '',
    });
    const [done, setDone] = useState(false);
    const [problem, setProblem] = useState<string | null>(null);
    const closeButton = useRef<HTMLButtonElement>(null);
    const hintId = useId();
    const incomplete =
        form.data.preferred_date === '' || form.data.preferred_time === '';

    useEffect(() => {
        if (done) {
            closeButton.current?.focus();
        }
    }, [done]);

    const close = () => {
        onClose();
        form.reset();
        form.clearErrors();
        setDone(false);
        setProblem(null);
    };

    const submit = () => {
        if (incomplete) {
            return;
        }

        setProblem(null);

        form.post(localize(store(propertyId).url), {
            onSuccess: () => setDone(true),
            onError: () => focusFirstInvalidSoon(),
            onHttpException: (response) => {
                const failure = readProblem(response);

                setProblem(
                    failure.status === 429
                        ? t('visits.dialog.rateLimited', {
                              minutes: retryMinutes(failure.retryAfter),
                          })
                        : failure.status === 403
                          ? t('visits.dialog.ownListing')
                          : failure.status === 404
                            ? t('visits.dialog.unavailable')
                            : t('visits.dialog.error'),
                );
            },
            onNetworkError: () => setProblem(t('visits.dialog.error')),
        }).catch(() => undefined);
    };

    return (
        <Dialog
            open={open}
            onClose={close}
            title={
                done
                    ? t('visits.dialog.success.title')
                    : t('visits.dialog.title')
            }
            description={
                done
                    ? undefined
                    : t('visits.dialog.description', { title: propertyTitle })
            }
            dismissible={!form.processing}
            footer={
                done ? (
                    <>
                        <Button
                            ref={closeButton}
                            variant="outline"
                            onClick={close}
                        >
                            {t('common.close')}
                        </Button>
                        <AppLink
                            href={myVisitsUrl}
                            className="inline-flex min-h-11 items-center px-3 text-base font-semibold text-brand-700 underline-offset-4 hover:underline"
                        >
                            {t('visits.dialog.success.open')}
                        </AppLink>
                    </>
                ) : (
                    <>
                        {incomplete ? (
                            <p
                                id={hintId}
                                className="basis-full text-end text-sm text-ink-muted"
                            >
                                {t('visits.dialog.submitHint')}
                            </p>
                        ) : null}
                        <Button
                            variant="outline"
                            onClick={close}
                            aria-disabled={form.processing || undefined}
                        >
                            {t('visits.dialog.cancel')}
                        </Button>
                        <Button
                            loading={form.processing}
                            aria-disabled={incomplete || undefined}
                            aria-describedby={incomplete ? hintId : undefined}
                            onClick={submit}
                        >
                            {t('visits.dialog.submit')}
                        </Button>
                    </>
                )
            }
        >
            {done ? (
                <Alert tone="success">{t('visits.dialog.success.body')}</Alert>
            ) : (
                <form
                    className="space-y-4"
                    noValidate
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit();
                    }}
                >
                    <Alert tone="info">{t('visits.disclaimer')}</Alert>
                    {problem ? <Alert tone="danger">{problem}</Alert> : null}
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            label={t('visits.dialog.date')}
                            helper={t('visits.dialog.dateHelper')}
                            error={form.errors.preferred_date}
                            required
                        >
                            <Input
                                type="date"
                                name="preferred_date"
                                min={dhakaDate(0)}
                                max={dhakaDate(WINDOW_DAYS)}
                                value={form.data.preferred_date}
                                onChange={(event) =>
                                    form.setData(
                                        'preferred_date',
                                        event.target.value,
                                    )
                                }
                                data-autofocus
                            />
                        </FormField>
                        <FormField
                            label={t('visits.dialog.time')}
                            helper={t('visits.dialog.timeHelper')}
                            error={form.errors.preferred_time}
                            required
                        >
                            <Select
                                name="preferred_time"
                                value={form.data.preferred_time}
                                onChange={(event) =>
                                    form.setData(
                                        'preferred_time',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">
                                    {t('visits.dialog.timePlaceholder')}
                                </option>
                                {visitTimeSlots().map((slot) => (
                                    <option key={slot} value={slot}>
                                        {formatVisitTime(slot, locale)}
                                    </option>
                                ))}
                            </Select>
                        </FormField>
                    </div>
                    <FormField
                        label={t('visits.dialog.message')}
                        helper={t('visits.dialog.messageHelper')}
                        error={form.errors.message}
                        optional
                    >
                        <Textarea
                            name="message"
                            rows={3}
                            maxLength={MESSAGE_MAX}
                            value={form.data.message}
                            onChange={(event) =>
                                form.setData('message', event.target.value)
                            }
                        />
                    </FormField>
                    <div>
                        <Checkbox
                            label={t('visits.dialog.sharePhone')}
                            description={t('visits.dialog.sharePhoneHelper')}
                            checked={form.data.share_phone}
                            onChange={(event) =>
                                form.setData(
                                    'share_phone',
                                    event.target.checked,
                                )
                            }
                        />
                        {form.data.share_phone ? (
                            <FormField
                                className="mt-2"
                                label={t('visits.dialog.phone')}
                                helper={t('visits.dialog.phoneHelper')}
                                error={form.errors.buyer_phone}
                                optional
                            >
                                <Input
                                    type="tel"
                                    name="buyer_phone"
                                    inputMode="tel"
                                    autoComplete="tel"
                                    maxLength={20}
                                    placeholder="01XXXXXXXXX"
                                    value={form.data.buyer_phone}
                                    onChange={(event) =>
                                        form.setData(
                                            'buyer_phone',
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>
                        ) : null}
                    </div>
                </form>
            )}
        </Dialog>
    );
}
