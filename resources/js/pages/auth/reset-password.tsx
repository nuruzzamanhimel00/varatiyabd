import { Form } from '@inertiajs/react';
import { PageTitle } from '@/components/PageTitle';
import { Button, Card, CardBody, FormField, Input } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AuthLayout } from '@/layouts';
import { store } from '@/routes/password';
import { PasswordInput } from './partials/PasswordInput';
import { useLocalizedUrl } from './partials/useLocalizedUrl';

type ResetPasswordProps = {
    token: string;
    email: string;
};

export default function ResetPassword({ token, email }: ResetPasswordProps) {
    const t = useT();
    const localized = useLocalizedUrl();

    return (
        <>
            <PageTitle title={t('auth.reset.title')} />

            <Card>
                <CardBody className="space-y-6 sm:p-8">
                    <div className="space-y-1">
                        <h1 className="text-2xl font-bold text-ink">
                            {t('auth.reset.title')}
                        </h1>
                        <p className="text-base text-ink-muted">
                            {t('auth.reset.subtitle')}
                        </p>
                    </div>

                    <Form
                        noValidate
                        action={localized(store.url())}
                        method="post"
                        transform={(data) => ({ ...data, token })}
                        resetOnError={['password', 'password_confirmation']}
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
                                        defaultValue={email}
                                        autoComplete="username"
                                        inputMode="email"
                                        autoCapitalize="none"
                                    />
                                </FormField>

                                <FormField
                                    label={t('auth.reset.newPassword')}
                                    helper={t('auth.password.hint')}
                                    error={errors.password}
                                    required
                                >
                                    <PasswordInput
                                        name="password"
                                        autoComplete="new-password"
                                        autoFocus
                                    />
                                </FormField>

                                <FormField
                                    label={t('auth.field.passwordConfirmation')}
                                    required
                                >
                                    <PasswordInput
                                        name="password_confirmation"
                                        autoComplete="new-password"
                                    />
                                </FormField>

                                <Button
                                    type="submit"
                                    fullWidth
                                    size="lg"
                                    loading={processing}
                                >
                                    {t('auth.reset.submit')}
                                </Button>
                            </>
                        )}
                    </Form>
                </CardBody>
            </Card>
        </>
    );
}

ResetPassword.layout = (page: React.ReactNode) => (
    <AuthLayout>{page}</AuthLayout>
);
