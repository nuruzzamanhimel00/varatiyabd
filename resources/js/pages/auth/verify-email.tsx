import { Form } from '@inertiajs/react';
import { MailCheck } from 'lucide-react';
import { PageTitle } from '@/components/PageTitle';
import { Button, Card, CardBody } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AuthLayout } from '@/layouts';
import { logout } from '@/routes';
import { send } from '@/routes/verification';
import { useLocalizedUrl } from './partials/useLocalizedUrl';

type VerifyEmailProps = {
    email: string;
};

export default function VerifyEmail({ email }: VerifyEmailProps) {
    const t = useT();
    const localized = useLocalizedUrl();

    return (
        <>
            <PageTitle title={t('auth.verify.title')} />

            <Card>
                <CardBody className="space-y-6 sm:p-8">
                    <div className="space-y-2">
                        <span
                            aria-hidden="true"
                            className="flex size-12 items-center justify-center rounded-full bg-brand-50 text-brand-600"
                        >
                            <MailCheck className="size-6" />
                        </span>
                        <h1 className="text-2xl font-bold text-ink">
                            {t('auth.verify.title')}
                        </h1>
                        <p className="text-base text-ink-muted">
                            {t('auth.verify.body', { email })}
                        </p>
                    </div>

                    <Form
                        noValidate
                        action={localized(send.url())}
                        method="post"
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                fullWidth
                                size="lg"
                                loading={processing}
                            >
                                {t('auth.verify.resend')}
                            </Button>
                        )}
                    </Form>

                    <Form
                        noValidate
                        action={localized(logout.url())}
                        method="post"
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="ghost"
                                fullWidth
                                disabled={processing}
                            >
                                {t('nav.logout')}
                            </Button>
                        )}
                    </Form>
                </CardBody>
            </Card>
        </>
    );
}

VerifyEmail.layout = (page: React.ReactNode) => <AuthLayout>{page}</AuthLayout>;
