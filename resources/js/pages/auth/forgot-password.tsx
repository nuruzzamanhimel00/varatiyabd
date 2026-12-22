import { Form, usePage } from '@inertiajs/react';
import { MailCheck } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { PageTitle } from '@/components/PageTitle';
import {
    Alert,
    Button,
    Card,
    CardBody,
    FormField,
    Input,
} from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AuthLayout } from '@/layouts';
import { login } from '@/routes';
import { email } from '@/routes/password';
import { useLocalizedUrl } from './partials/useLocalizedUrl';

export default function ForgotPassword() {
    const t = useT();
    const localized = useLocalizedUrl();
    const { flash } = usePage().props;

    return (
        <>
            <PageTitle title={t('auth.forgot.title')} />

            <Card>
                <CardBody className="space-y-6 sm:p-8">
                    <div className="space-y-1">
                        <h1 className="text-2xl font-bold text-ink">
                            {t('auth.forgot.title')}
                        </h1>
                        <p className="text-base text-ink-muted">
                            {t('auth.forgot.subtitle')}
                        </p>
                    </div>

                    {flash?.success ? (
                        <Alert
                            tone="success"
                            title={t('auth.forgot.sentTitle')}
                        >
                            <span className="flex items-start gap-2">
                                <MailCheck
                                    aria-hidden="true"
                                    className="mt-1 size-5 shrink-0"
                                />
                                {flash.success}
                            </span>
                        </Alert>
                    ) : null}

                    <Form
                        noValidate
                        action={localized(email.url())}
                        method="post"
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
                                        autoComplete="email"
                                        inputMode="email"
                                        autoCapitalize="none"
                                        autoFocus
                                    />
                                </FormField>

                                <Button
                                    type="submit"
                                    fullWidth
                                    size="lg"
                                    loading={processing}
                                >
                                    {t('auth.forgot.submit')}
                                </Button>
                            </>
                        )}
                    </Form>

                    <p className="text-center text-base">
                        <AppLink
                            href={login.url()}
                            className="inline-flex min-h-11 items-center font-semibold text-brand-700 underline-offset-4 hover:underline"
                        >
                            {t('auth.forgot.back')}
                        </AppLink>
                    </p>
                </CardBody>
            </Card>
        </>
    );
}

ForgotPassword.layout = (page: React.ReactNode) => (
    <AuthLayout>{page}</AuthLayout>
);
