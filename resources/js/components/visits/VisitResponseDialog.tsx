import { useForm } from '@inertiajs/react';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { Dialog } from '@/components/ui/Dialog';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Select } from '@/components/ui/Select';
import { Textarea } from '@/components/ui/Textarea';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { focusFirstInvalidSoon } from '@/lib/a11y';
import { reject, reschedule } from '@/routes/visits';
import type { VisitRow, VisitWindow } from '@/types/visits';
import { formatVisitTime, visitTimeSlots } from './visitFormat';

const NOTE_MAX = 500;

export type VisitResponseMode = 'reject' | 'reschedule';

export type VisitResponseDialogProps = {
    visit: VisitRow | null;
    mode: VisitResponseMode;
    window: VisitWindow;
    onClose: () => void;
};

/**
 * The owner's two answers that need more than a click: "decline" (optional
 * note) and "suggest another time" (date, time, optional note). Rendered
 * once per page; `visit` is the row being answered, or null when closed.
 */
export function VisitResponseDialog({
    visit,
    mode,
    window: bookingWindow,
    onClose,
}: VisitResponseDialogProps) {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const form = useForm({
        suggested_date: '',
        suggested_time: '',
        note: '',
    });
    const isReschedule = mode === 'reschedule';
    const statusError = (form.errors as Record<string, string | undefined>)
        .status;
    const incomplete =
        isReschedule &&
        (form.data.suggested_date === '' || form.data.suggested_time === '');

    const close = () => {
        onClose();
        form.reset();
        form.clearErrors();
    };

    const submit = () => {
        if (visit === null || incomplete) {
            return;
        }

        const action = isReschedule ? reschedule : reject;

        form.post(localize(action(visit.id).url), {
            preserveScroll: true,
            onSuccess: close,
            onError: () => focusFirstInvalidSoon(),
        });
    };

    return (
        <Dialog
            open={visit !== null}
            onClose={close}
            title={t(`visits.respond.${mode}.title`)}
            description={t(`visits.respond.${mode}.description`)}
            dismissible={!form.processing}
            footer={
                <>
                    <Button
                        variant="outline"
                        onClick={close}
                        aria-disabled={form.processing || undefined}
                    >
                        {t('visits.respond.cancel')}
                    </Button>
                    <Button
                        variant={isReschedule ? 'primary' : 'danger'}
                        loading={form.processing}
                        aria-disabled={incomplete || undefined}
                        onClick={submit}
                    >
                        {t(`visits.respond.${mode}.submit`)}
                    </Button>
                </>
            }
        >
            <form
                className="space-y-4"
                noValidate
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
            >
                {statusError ? (
                    <Alert tone="danger">{statusError}</Alert>
                ) : null}
                {isReschedule ? (
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            label={t('visits.dialog.date')}
                            error={form.errors.suggested_date}
                            required
                        >
                            <Input
                                type="date"
                                name="suggested_date"
                                min={bookingWindow.min_date}
                                max={bookingWindow.max_date}
                                value={form.data.suggested_date}
                                onChange={(event) =>
                                    form.setData(
                                        'suggested_date',
                                        event.target.value,
                                    )
                                }
                                data-autofocus
                            />
                        </FormField>
                        <FormField
                            label={t('visits.dialog.time')}
                            error={form.errors.suggested_time}
                            required
                        >
                            <Select
                                name="suggested_time"
                                value={form.data.suggested_time}
                                onChange={(event) =>
                                    form.setData(
                                        'suggested_time',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">
                                    {t('visits.dialog.timePlaceholder')}
                                </option>
                                {visitTimeSlots(
                                    bookingWindow.earliest_time,
                                    bookingWindow.latest_time,
                                ).map((slot) => (
                                    <option key={slot} value={slot}>
                                        {formatVisitTime(slot, locale)}
                                    </option>
                                ))}
                            </Select>
                        </FormField>
                    </div>
                ) : null}
                <FormField
                    label={t('visits.respond.note')}
                    helper={t('visits.respond.noteHelper')}
                    error={form.errors.note}
                    optional
                >
                    <Textarea
                        name="note"
                        rows={3}
                        maxLength={NOTE_MAX}
                        value={form.data.note}
                        onChange={(event) =>
                            form.setData('note', event.target.value)
                        }
                        data-autofocus={isReschedule ? undefined : true}
                    />
                </FormField>
            </form>
        </Dialog>
    );
}
