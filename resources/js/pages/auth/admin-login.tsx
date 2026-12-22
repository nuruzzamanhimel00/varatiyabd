import { Form } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { PageTitle } from '@/components/PageTitle';
import { Button, Card, CardBody, FormField, Input } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AuthLayout } from '@/layouts';
import { store } from '@/routes/admin/login';
import { PasswordInput } from './partials/PasswordInput';
import { useLocalizedUrl } from './partials/useLocalizedUrl';

export default function AdminLogin() {
    const t = useT();
    const localized = useLocalizedUrl();

    return (
        <>
            <PageTitle title={t('auth.admin.title')} />

            <Card>
                <CardBody className="space-y-6 sm:p-8">
                    <div className="space-y-2">
                        <span
                            aria-hidden="true"
                            className="flex size-12 items-center justify-center rounded-control bg-navy-900 text-white"
                        >
                            <ShieldCheck className="size-6" />
                        </span>
                        <h1 className="text-2xl font-bold text-ink">
                            {t('auth.admin.title')}
                        </h1>
                        <p className="text-base text-ink-muted">
                            {t('auth.admin.subtitle')}
                        </p>
                    </div>

                    <Form
                        noValidate
                        action={localized(store.url())}
                        method="post"
                        resetOnError={['password']}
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

                                <Button
                                    type="submit"
                                    fullWidth
                                    size="lg"
                                    loading={processing}
                                >
                                    {t('auth.admin.submit')}
                                </Button>
                            </>
                        )}
                    </Form>
                </CardBody>
            </Card>
        </>
    );
}

AdminLogin.layout = (page: React.ReactNode) => (
    <AuthLayout variant="admin">{page}</AuthLayout>
);
