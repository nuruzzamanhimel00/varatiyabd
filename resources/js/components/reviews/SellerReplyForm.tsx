import { useForm } from '@inertiajs/react';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { Button } from '@/components/ui/Button';
import { FormField } from '@/components/ui/FormField';
import { Textarea } from '@/components/ui/Textarea';
import { useT } from '@/hooks/useT';
import { focusFirstInvalidSoon } from '@/lib/a11y';
import { reply } from '@/routes/seller/reviews';

/**
 * The seller's single plain-text reply to a public review. Once posted it
 * cannot be edited, so the form says so before sending.
 */
export function SellerReplyForm({
    reviewId,
    max,
}: {
    reviewId: number;
    max: number;
}) {
    const t = useT();
    const localize = useLocalizedUrl();
    const form = useForm({ body: '' });
    const empty = form.data.body.trim().length < 2;

    return (
        <form
            noValidate
            className="space-y-3"
            onSubmit={(event) => {
                event.preventDefault();

                if (empty) {
                    return;
                }

                form.post(localize(reply(reviewId).url), {
                    preserveScroll: true,
                    onSuccess: () => form.reset(),
                    onError: () => focusFirstInvalidSoon(),
                });
            }}
        >
            <FormField
                label={t('reviews.reply.label')}
                helper={t('reviews.reply.helper')}
                error={form.errors.body}
            >
                <Textarea
                    name="body"
                    rows={3}
                    maxLength={max}
                    value={form.data.body}
                    onChange={(event) =>
                        form.setData('body', event.target.value)
                    }
                />
            </FormField>
            <Button
                type="submit"
                size="sm"
                loading={form.processing}
                aria-disabled={empty || undefined}
            >
                {t('reviews.reply.submit')}
            </Button>
        </form>
    );
}
