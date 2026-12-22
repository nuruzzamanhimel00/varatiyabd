import { Form } from '@inertiajs/react';
import {
    Ban,
    Clock,
    MailWarning,
    PauseCircle,
    ShieldAlert,
    XCircle,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { PageTitle } from '@/components/PageTitle';
import { Alert, Button, Card, CardBody, StatusBadge } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AuthLayout } from '@/layouts';
import { logout } from '@/routes';
import { send } from '@/routes/verification';
import type { UserStatus } from '@/types/auth';
import { useLocalizedUrl } from '../auth/partials/useLocalizedUrl';

type StatusProps = {
    status: Exclude<UserStatus, 'approved'>;
    reason: string | null;
    emailVerified: boolean;
    email: string;
};

const icons: Record<StatusProps['status'], ReactNode> = {
    pending: <Clock aria-hidden="true" className="size-7" />,
    rejected: <XCircle aria-hidden="true" className="size-7" />,
    suspended: <PauseCircle aria-hidden="true" className="size-7" />,
    blocked: <Ban aria-hidden="true" className="size-7" />,
};

export default function AccountStatus({
    status,
    reason,
    emailVerified,
    email,
}: StatusProps) {
    const t = useT();
    const localized = useLocalizedUrl();

    return (
        <>
            <PageTitle title={t(`account.status.${status}.title`)} />

            <Card>
                <CardBody className="space-y-6 sm:p-8">
                    <div className="space-y-3">
                        <span
                            aria-hidden="true"
                            className="flex size-14 items-center justify-center rounded-full bg-brand-50 text-brand-700"
                        >
                            {icons[status] ?? <ShieldAlert />}
                        </span>
                        <StatusBadge status={status} />
                        <h1 className="text-2xl font-bold text-ink">
                            {t(`account.status.${status}.title`)}
                        </h1>
                        <p className="text-base text-ink-muted">
                            {t(`account.status.${status}.body`)}
                        </p>
                    </div>

                    {reason ? (
                        <Alert
                            tone={status === 'pending' ? 'info' : 'warning'}
                            title={t('account.status.reasonTitle')}
                        >
                            <span className="break-words whitespace-pre-line">
                                {reason}
                            </span>
                        </Alert>
                    ) : null}

                    {!emailVerified ? (
                        <Alert
                            tone="warning"
                            title={t('account.status.verifyTitle')}
                        >
                            <p>{t('account.status.verifyBody', { email })}</p>
                            <Form
                                noValidate
                                action={localized(send.url())}
                                method="post"
                                className="mt-2"
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        size="sm"
                                        loading={processing}
                                        leadingIcon={
                                            <MailWarning
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                        }
                                    >
                                        {t('auth.verify.resend')}
                                    </Button>
                                )}
                            </Form>
                        </Alert>
                    ) : null}

                    <Form
                        noValidate
                        action={localized(logout.url())}
                        method="post"
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="outline"
                                fullWidth
                                loading={processing}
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

AccountStatus.layout = (page: ReactNode) => <AuthLayout>{page}</AuthLayout>;
