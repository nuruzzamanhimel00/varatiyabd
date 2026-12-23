import { useForm } from '@inertiajs/react';
import { useId } from 'react';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { Button } from '@/components/ui/Button';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Textarea } from '@/components/ui/Textarea';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { focusFirstInvalidSoon } from '@/lib/a11y';
import { localizeDigits } from '@/lib/format';
import { store } from '@/routes/reviews';
import type { ReviewViewer } from '@/types/reviews';
import { StarInput } from './StarInput';

const TITLE_MAX = 120;

export type ReviewFormProps = {
    sellerId: number;
    viewer: ReviewViewer;
    onDone: () => void;
    onCancel: () => void;
};

/**
 * "Write a review" form. Plain text only; the server picks the qualifying
 * contact and re-checks eligibility, length and the rate limit.
 */
export function ReviewForm({
    sellerId,
    viewer,
    onDone,
    onCancel,
}: ReviewFormProps) {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const ratingErrorId = useId();
    const form = useForm({ rating: '', title: '', body: '' });
    const length = form.data.body.trim().length;
    const short = length < viewer.min_text_length;

    const submit = () => {
        form.post(localize(store(sellerId).url), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onDone();
            },
            onError: () => focusFirstInvalidSoon(),
        });
    };

    return (
        <form
            noValidate
            className="space-y-4 rounded-card border border-line bg-surface p-4 shadow-card sm:p-5"
            onSubmit={(event) => {
                event.preventDefault();
                submit();
            }}
        >
            <h3 className="text-lg font-semibold text-ink">
                {t('reviews.form.title')}
            </h3>

            <div>
                <p className="mb-1 text-base font-medium text-ink">
                    {t('reviews.form.rating')}
                    <span className="text-danger-fg"> *</span>
                </p>
                <StarInput
                    value={form.data.rating}
                    onChange={(value) => form.setData('rating', value)}
                    invalid={Boolean(form.errors.rating)}
                    describedBy={form.errors.rating ? ratingErrorId : undefined}
                />
                {form.errors.rating ? (
                    <p
                        id={ratingErrorId}
                        role="alert"
                        className="mt-1 text-sm text-danger-fg"
                    >
                        {form.errors.rating}
                    </p>
                ) : null}
            </div>

            <FormField
                label={t('reviews.form.headline')}
                error={form.errors.title}
                optional
            >
                <Input
                    name="title"
                    maxLength={TITLE_MAX}
                    value={form.data.title}
                    onChange={(event) =>
                        form.setData('title', event.target.value)
                    }
                />
            </FormField>

            <FormField
                label={t('reviews.form.body')}
                helper={t('reviews.form.bodyHelper', {
                    min: localizeDigits(viewer.min_text_length, locale),
                })}
                error={form.errors.body}
                required
            >
                <Textarea
                    name="body"
                    rows={5}
                    maxLength={viewer.body_max}
                    value={form.data.body}
                    onChange={(event) =>
                        form.setData('body', event.target.value)
                    }
                />
            </FormField>
            <p className="-mt-2 text-end text-sm text-ink-subtle tabular-nums">
                {localizeDigits(length, locale)} /{' '}
                {localizeDigits(viewer.body_max, locale)}
            </p>

            <p className="text-sm text-ink-muted">
                {t('reviews.form.plainText')}
            </p>

            <div className="flex flex-wrap justify-end gap-2">
                <Button
                    type="button"
                    variant="outline"
                    onClick={onCancel}
                    aria-disabled={form.processing || undefined}
                >
                    {t('reviews.form.cancel')}
                </Button>
                <Button
                    type="submit"
                    loading={form.processing}
                    aria-disabled={
                        form.data.rating === '' || short || undefined
                    }
                >
                    {t('reviews.form.submit')}
                </Button>
            </div>
        </form>
    );
}
