import { useHttp } from '@inertiajs/react';
import { useEffect, useId, useRef, useState } from 'react';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { Dialog } from '@/components/ui/Dialog';
import { FormField } from '@/components/ui/FormField';
import { Select } from '@/components/ui/Select';
import { Textarea } from '@/components/ui/Textarea';
import { useT } from '@/hooks/useT';
import { focusFirstInvalidSoon } from '@/lib/a11y';
import { store } from '@/routes/reports';
import type { ReportReason } from '@/types/engagement';
import { readProblem } from './httpFeedback';
import { useLocalizedUrl } from './useLocalizedUrl';

export const REPORT_REASONS: readonly ReportReason[] = [
    'fake_property',
    'incorrect_information',
    'wrong_location',
    'duplicate_listing',
    'already_rented',
    'suspicious_seller',
    'inappropriate_content',
    'other',
];

const DETAILS_MAX = 1000;

export type ReportDialogProps = {
    propertyId: number;
    open: boolean;
    onClose: () => void;
};

type ReportResponse = { reported: boolean; message?: string };

/**
 * "Report this listing" dialog (SRS 13.5). Controlled: render it next to a
 * button that toggles `open`; only signed-in users should see that button.
 * States: form / submitting / field errors / server problem / success.
 * The server enforces one open report per listing and a daily limit.
 */
export function ReportDialog({ propertyId, open, onClose }: ReportDialogProps) {
    const t = useT();
    const localize = useLocalizedUrl();
    const form = useHttp<{ reason: string; details: string }, ReportResponse>({
        reason: '',
        details: '',
    });
    const [done, setDone] = useState(false);
    const [problem, setProblem] = useState<string | null>(null);
    const closeButton = useRef<HTMLButtonElement>(null);
    const hintId = useId();
    const needsReason = form.data.reason === '';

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
        setProblem(null);

        form.post(localize(store(propertyId).url), {
            onSuccess: () => setDone(true),
            onError: () => focusFirstInvalidSoon(),
            onHttpException: (response) => {
                setProblem(
                    readProblem(response).status === 429
                        ? t('engagement.report.rateLimited')
                        : t('engagement.report.error'),
                );
            },
            onNetworkError: () => setProblem(t('engagement.report.error')),
        }).catch(() => undefined);
    };

    return (
        <Dialog
            open={open}
            onClose={close}
            title={
                done
                    ? t('engagement.report.success.title')
                    : t('engagement.report.title')
            }
            description={done ? undefined : t('engagement.report.description')}
            dismissible={!form.processing}
            footer={
                done ? (
                    <Button ref={closeButton} onClick={close}>
                        {t('common.close')}
                    </Button>
                ) : (
                    <>
                        {needsReason ? (
                            <p
                                id={hintId}
                                className="basis-full text-end text-sm text-ink-muted"
                            >
                                {t('engagement.report.submitHint')}
                            </p>
                        ) : null}
                        <Button
                            variant="outline"
                            onClick={close}
                            aria-disabled={form.processing || undefined}
                        >
                            {t('engagement.report.cancel')}
                        </Button>
                        <Button
                            loading={form.processing}
                            aria-disabled={needsReason || undefined}
                            aria-describedby={needsReason ? hintId : undefined}
                            onClick={submit}
                        >
                            {t('engagement.report.submit')}
                        </Button>
                    </>
                )
            }
        >
            {done ? (
                <Alert tone="success">
                    {t('engagement.report.success.body')}
                </Alert>
            ) : (
                <form
                    className="space-y-4"
                    noValidate
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (form.data.reason !== '') {
                            submit();
                        }
                    }}
                >
                    {problem ? <Alert tone="danger">{problem}</Alert> : null}
                    <FormField
                        label={t('engagement.report.reason')}
                        error={form.errors.reason}
                        required
                    >
                        <Select
                            value={form.data.reason}
                            onChange={(event) =>
                                form.setData('reason', event.target.value)
                            }
                            data-autofocus
                        >
                            <option value="">
                                {t('engagement.report.reasonPlaceholder')}
                            </option>
                            {REPORT_REASONS.map((reason) => (
                                <option key={reason} value={reason}>
                                    {t(`engagement.report.reason.${reason}`)}
                                </option>
                            ))}
                        </Select>
                    </FormField>
                    <FormField
                        label={t('engagement.report.details')}
                        helper={t('engagement.report.detailsHelper')}
                        error={form.errors.details}
                        optional
                    >
                        <Textarea
                            rows={4}
                            maxLength={DETAILS_MAX}
                            value={form.data.details}
                            onChange={(event) =>
                                form.setData('details', event.target.value)
                            }
                        />
                    </FormField>
                </form>
            )}
        </Dialog>
    );
}
