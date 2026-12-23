import { Form, usePage } from '@inertiajs/react';
import { Bell, UserRound } from 'lucide-react';
import type { ReactNode } from 'react';
import { EmailPreferencesCard } from '@/components/email/EmailPreferencesCard';
import type { EmailPreferenceValues } from '@/components/email/EmailPreferencesCard';
import { PageTitle } from '@/components/PageTitle';
import {
    Button,
    ButtonLink,
    Card,
    CardBody,
    CardHeader,
    CardTitle,
    FormField,
    Select,
} from '@/components/ui';
import { useT } from '@/hooks/useT';
import { DashboardLayout } from '@/layouts';
import { dashboardNav } from '@/lib/nav';
import { update } from '@/routes/settings';
import type { Locale, PageProps } from '@/types/shared';
import { useLocalizedUrl } from '../auth/partials/useLocalizedUrl';

type Props = PageProps<{
    settings: { locale: Locale };
    emailPreferences: EmailPreferenceValues;
}>;

export default function Settings() {
    const t = useT();
    const localized = useLocalizedUrl();
    const { settings, emailPreferences } = usePage<Props>().props;

    return (
        <div className="mx-auto max-w-3xl space-y-6 p-4 sm:p-6 lg:p-8">
            <PageTitle title={t('dashboard.settings.title')} />

            <header className="space-y-1">
                <h1 className="text-2xl font-bold text-ink">
                    {t('dashboard.settings.title')}
                </h1>
                <p className="text-base text-ink-muted">
                    {t('dashboard.settings.subtitle')}
                </p>
            </header>

            <Card as="section" aria-labelledby="settings-language">
                <CardHeader>
                    <CardTitle id="settings-language">
                        {t('dashboard.settings.language.title')}
                    </CardTitle>
                </CardHeader>
                <CardBody>
                    <Form
                        action={localized(update.url())}
                        method="patch"
                        className="space-y-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <FormField
                                    label={t(
                                        'dashboard.settings.language.label',
                                    )}
                                    helper={t(
                                        'dashboard.settings.language.helper',
                                    )}
                                    error={errors.locale}
                                    required
                                >
                                    <Select
                                        name="locale"
                                        defaultValue={settings.locale}
                                    >
                                        <option value="bn">
                                            {t(
                                                'dashboard.settings.language.bn',
                                            )}
                                        </option>
                                        <option value="en">
                                            {t(
                                                'dashboard.settings.language.en',
                                            )}
                                        </option>
                                    </Select>
                                </FormField>
                                <Button type="submit" loading={processing}>
                                    {t('common.save')}
                                </Button>
                            </>
                        )}
                    </Form>
                </CardBody>
            </Card>

            <Card as="section" aria-labelledby="settings-notifications">
                <CardHeader>
                    <CardTitle id="settings-notifications">
                        {t('dashboard.settings.notifications.title')}
                    </CardTitle>
                </CardHeader>
                <CardBody className="space-y-4">
                    <p className="text-base text-ink-muted">
                        {t('dashboard.settings.notifications.body')}
                    </p>
                    <ButtonLink
                        href={dashboardNav.notifications}
                        variant="outline"
                        leadingIcon={
                            <Bell aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('dashboard.settings.notifications.open')}
                    </ButtonLink>
                </CardBody>
            </Card>

            <EmailPreferencesCard preferences={emailPreferences} />

            <Card as="section" aria-labelledby="settings-account">
                <CardHeader>
                    <CardTitle id="settings-account">
                        {t('dashboard.settings.account.title')}
                    </CardTitle>
                </CardHeader>
                <CardBody className="space-y-4">
                    <p className="text-base text-ink-muted">
                        {t('dashboard.settings.account.body')}
                    </p>
                    <ButtonLink
                        href={dashboardNav.profile}
                        variant="outline"
                        leadingIcon={
                            <UserRound aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('dashboard.settings.account.open')}
                    </ButtonLink>
                </CardBody>
            </Card>
        </div>
    );
}

Settings.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
