import { Form } from '@inertiajs/react';
import { AppLink } from '@/components/AppLink';
import { PageTitle } from '@/components/PageTitle';
import {
    Button,
    Card,
    CardBody,
    Checkbox,
    FormField,
    Input,
} from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AuthLayout } from '@/layouts';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { PasswordInput } from './partials/PasswordInput';
import { useLocalizedUrl } from './partials/useLocalizedUrl';

export default function Login() {
    const t = useT();
    const localized = useLocalizedUrl();

    return (
        <>
            <PageTitle title={t('auth.login.title')} />

            <Card>
                <CardBody className="space-y-6 sm:p-8">
                    <div className="space-y-1">
                        <h1 className="text-2xl font-bold text-ink">
                            {t('auth.login.title')}
                        </h1>
                        <p className="text-base text-ink-muted">
                            {t('auth.login.subtitle')}
                        </p>
                    </div>

                    <Form
                        noValidate
                        action={localized(store.url())}
                        method="post"
                        resetOnError={['password']}
                        onError={() => {
                            // The password was cleared: put the cursor back on it,
                            // unless the email itself is what is missing.
                            window.setTimeout(() => {
                                const email =
                                    document.querySelector<HTMLInputElement>(
                                        'input[name="email"]',
                                    );

                                if (email && email.value.trim() !== '') {
                                    document
                                        .querySelector<HTMLInputElement>(
                                            'input[name="password"]',
                                        )
                                        ?.focus();
                                }
                            }, 100);
                        }}
                        className="space-y-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <FormField
                                    label={t('auth.field.email')}
                                    error={errors.email}
                                    required
                                >
                                    <Input
                                        name="email"
                                        type="email"
                                        autoComplete="username"
                                        inputMode="email"
                                        autoCapitalize="none"
                                        autoFocus
                                    />
                                </FormField>

                                <FormField
                                    label={t('auth.field.password')}
                                    error={errors.password}
                                    required
                                >
                                    <PasswordInput
                                        name="password"
                                        autoComplete="current-password"
                                    />
                                </FormField>

                                <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                                    <Checkbox
                                        name="remember"
                                        value="1"
                                        label={t('auth.login.remember')}
                                    />
                                    <AppLink
                                        href={request.url()}
                                        className="inline-flex min-h-11 items-center text-base font-medium text-brand-700 underline-offset-4 hover:underline"
                                    >
                                        {t('auth.login.forgot')}
                                    </AppLink>
                                </div>

                                <Button
                                    type="submit"
                                    fullWidth
                                    size="lg"
                                    loading={processing}
                                >
                                    {t('auth.login.submit')}
                                </Button>
                            </>
                        )}
                    </Form>

                    <p className="text-center text-base text-ink-muted">
                        {t('auth.login.noAccount')}{' '}
                        <AppLink
                            href={register.url()}
                            className="inline-flex min-h-11 items-center font-semibold text-brand-700 underline-offset-4 hover:underline"
                        >
                            {t('auth.login.createAccount')}
                        </AppLink>
                    </p>
                </CardBody>
            </Card>
        </>
    );
}

Login.layout = (page: React.ReactNode) => <AuthLayout>{page}</AuthLayout>;
