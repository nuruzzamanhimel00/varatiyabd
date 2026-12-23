import { useForm } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import type { FormEvent } from 'react';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardBody, CardHeader, CardTitle } from '@/components/ui/Card';
import { Checkbox } from '@/components/ui/Checkbox';
import { useT } from '@/hooks/useT';
import { update } from '@/routes/settings/email-preferences';

export type EmailPreferenceValues = Record<string, boolean>;

/**
 * The "Email notifications" section of the account settings (SRS 14.6): one
 * switch per optional category, plus a locked row for the mail that is always
 * sent (verification, password reset, account status).
 */
export function EmailPreferencesCard({
    preferences,
}: {
    preferences: EmailPreferenceValues;
}) {
    const t = useT();
    const localize = useLocalizedUrl();
    const form = useForm<{ preferences: EmailPreferenceValues }>({
        preferences,
    });
    const categories = Object.keys(preferences);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.patch(localize(update.url()), { preserveScroll: true });
    };

    return (
        <Card as="section" aria-labelledby="settings-email">
            <CardHeader>
                <CardTitle id="settings-email">
                    {t('email.preferences.title')}
                </CardTitle>
            </CardHeader>
            <CardBody>
                <form onSubmit={submit} className="space-y-5">
                    <p className="text-base text-ink-muted">
                        {t('email.preferences.intro')}
                    </p>

                    <fieldset className="space-y-1">
                        <legend className="mb-1 text-base font-semibold text-ink">
                            {t('email.preferences.optionalTitle')}
                        </legend>
                        {categories.map((category) => (
                            <Checkbox
                                key={category}
                                name={`preferences[${category}]`}
                                label={t(`email.category.${category}`)}
                                description={t(
                                    `email.categoryHint.${category}`,
                                )}
                                checked={form.data.preferences[category]}
                                onChange={(event) =>
                                    form.setData('preferences', {
                                        ...form.data.preferences,
                                        [category]: event.target.checked,
                                    })
                                }
                            />
                        ))}
                        {form.errors.preferences ? (
                            <p role="alert" className="text-sm text-danger-fg">
                                {form.errors.preferences}
                            </p>
                        ) : null}
                    </fieldset>

                    <div className="flex items-start gap-3 rounded-card border border-line bg-surface-sunken p-4">
                        <Lock
                            aria-hidden="true"
                            className="mt-1 size-5 shrink-0 text-ink-muted"
                        />
                        <div className="min-w-0 space-y-1">
                            <p className="flex flex-wrap items-center gap-2 text-base font-semibold text-ink">
                                {t('email.category.mandatory')}
                                <Badge tone="neutral">
                                    {t('email.preferences.alwaysSent')}
                                </Badge>
                            </p>
                            <p className="text-sm text-ink-muted">
                                {t('email.categoryHint.mandatory')}{' '}
                                {t('email.preferences.alwaysSentNote')}
                            </p>
                        </div>
                    </div>

                    <Button type="submit" loading={form.processing}>
                        {form.processing
                            ? t('email.preferences.saving')
                            : t('email.preferences.save')}
                    </Button>
                </form>
            </CardBody>
        </Card>
    );
}
