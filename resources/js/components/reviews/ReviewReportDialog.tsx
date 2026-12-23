import { useForm } from '@inertiajs/react';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { Button } from '@/components/ui/Button';
import { Dialog } from '@/components/ui/Dialog';
import { FormField } from '@/components/ui/FormField';
import { Select } from '@/components/ui/Select';
import { Textarea } from '@/components/ui/Textarea';
import { useT } from '@/hooks/useT';
import { focusFirstInvalidSoon } from '@/lib/a11y';
import { report } from '@/routes/reviews';
import type { ReviewReportReason } from '@/types/reviews';

export const REVIEW_REPORT_REASONS: readonly ReviewReportReason[] = [
    'spam',
    'offensive',
    'fake',
    'personal_info',
    'other',
];

const NOTE_MAX = 500;

export type ReviewReportDialogProps = {
    /** The review being reported, or null while the dialog is closed. */
    reviewId: number | null;
    onClose: () => void;
};

/**
 * "Report this review" dialog. The server allows one report per user and
 * review and shows the result as a flash message.
 */
export function ReviewReportDialog({
    reviewId,
    onClose,
}: ReviewReportDialogProps) {
    const t = useT();
    const localize = useLocalizedUrl();
    const form = useForm({ reason: '', note: '' });
    const needsReason = form.data.reason === '';

    const close = () => {
        onClose();
        form.reset();
        form.clearErrors();
    };

    const submit = () => {
        if (reviewId === null || needsReason) {
            return;
        }

        form.post(localize(report(reviewId).url), {
            preserveScroll: true,
            onSuccess: close,
            onError: () => focusFirstInvalidSoon(),
        });
    };

    return (
        <Dialog
            open={reviewId !== null}
            onClose={close}
            title={t('reviews.report.title')}
            description={t('reviews.report.description')}
            dismissible={!form.processing}
            footer={
                <>
                    <Button
                        variant="outline"
                        onClick={close}
                        aria-disabled={form.processing || undefined}
                    >
                        {t('reviews.report.cancel')}
                    </Button>
                    <Button
                        loading={form.processing}
                        aria-disabled={needsReason || undefined}
                        onClick={submit}
                    >
                        {t('reviews.report.submit')}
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
                <FormField
                    label={t('reviews.report.reason')}
                    error={form.errors.reason}
                    required
                >
                    <Select
                        name="reason"
                        value={form.data.reason}
                        onChange={(event) =>
                            form.setData('reason', event.target.value)
                        }
                        data-autofocus
                    >
                        <option value="">
                            {t('reviews.report.reasonPlaceholder')}
                        </option>
                        {REVIEW_REPORT_REASONS.map((reason) => (
                            <option key={reason} value={reason}>
                                {t(`reviews.report.reasons.${reason}`)}
                            </option>
                        ))}
                    </Select>
                </FormField>
                <FormField
                    label={t('reviews.report.note')}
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
                    />
                </FormField>
            </form>
        </Dialog>
    );
}
