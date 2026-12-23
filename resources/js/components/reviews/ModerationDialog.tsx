import { useForm } from '@inertiajs/react';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { Button } from '@/components/ui/Button';
import type { ButtonVariant } from '@/components/ui/Button';
import { Dialog } from '@/components/ui/Dialog';
import { FormField } from '@/components/ui/FormField';
import { Textarea } from '@/components/ui/Textarea';
import { useT } from '@/hooks/useT';
import { focusFirstInvalidSoon } from '@/lib/a11y';

const NOTE_MAX = 500;

export type ModerationDialogProps = {
    /** The route URL to post to, or null while the dialog is closed. */
    url: string | null;
    title: string;
    description: string;
    submitLabel: string;
    /** The note is required (e.g. a rejection reason the reviewer will see). */
    required?: boolean;
    variant?: ButtonVariant;
    onClose: () => void;
};

/**
 * A moderator action with a note (reject, hide, dismiss, warn). Rendered
 * once per page; the server validates and audits the action.
 */
export function ModerationDialog({
    url,
    title,
    description,
    submitLabel,
    required = false,
    variant = 'primary',
    onClose,
}: ModerationDialogProps) {
    const t = useT();
    const localize = useLocalizedUrl();
    const form = useForm({ note: '' });
    const incomplete = required && form.data.note.trim() === '';

    const close = () => {
        onClose();
        form.reset();
        form.clearErrors();
    };

    const submit = () => {
        if (url === null || incomplete) {
            return;
        }

        form.post(localize(url), {
            preserveScroll: true,
            onSuccess: close,
            onError: () => focusFirstInvalidSoon(),
        });
    };

    return (
        <Dialog
            open={url !== null}
            onClose={close}
            title={title}
            description={description}
            dismissible={!form.processing}
            footer={
                <>
                    <Button
                        variant="outline"
                        onClick={close}
                        aria-disabled={form.processing || undefined}
                    >
                        {t('reviews.admin.cancel')}
                    </Button>
                    <Button
                        variant={variant}
                        loading={form.processing}
                        aria-disabled={incomplete || undefined}
                        onClick={submit}
                    >
                        {submitLabel}
                    </Button>
                </>
            }
        >
            <form
                noValidate
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
            >
                <FormField
                    label={t('reviews.admin.note')}
                    error={form.errors.note}
                    required={required}
                    optional={!required}
                >
                    <Textarea
                        name="note"
                        rows={3}
                        maxLength={NOTE_MAX}
                        value={form.data.note}
                        onChange={(event) =>
                            form.setData('note', event.target.value)
                        }
                        data-autofocus
                    />
                </FormField>
            </form>
        </Dialog>
    );
}
