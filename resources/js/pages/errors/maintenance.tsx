import { Head, Link } from '@inertiajs/react';
import { Wrench } from 'lucide-react';
import type { ReactNode } from 'react';
import { Card, CardBody } from '@/components/ui/Card';
import { buttonVariants } from '@/components/ui/Button';
import { useAuth } from '@/hooks/useAuth';
import { useT } from '@/hooks/useT';
import { AuthLayout } from '@/layouts/AuthLayout';
import { authNav } from '@/lib/nav';

type Props = {
    /** The admin's maintenance message in the visitor's language; null shows the default text. */
    message: string | null;
};

/**
 * The 503 page shown to everyone but admins while maintenance mode is on
 * (EnforceMaintenanceMode). A signed-in non-admin gets a sign-out button so an
 * administrator account can still be used on the same device.
 */
export default function Maintenance({ message }: Props) {
    const t = useT();
    const { isGuest } = useAuth();

    return (
        <>
            <Head title={t('settings.maintenancePage.title')} />
            <Card as="section">
                <CardBody className="space-y-4 py-8 text-center">
                    <span
                        aria-hidden="true"
                        className="mx-auto flex size-16 items-center justify-center rounded-full bg-warning-bg text-warning-fg"
                    >
                        <Wrench className="size-8" />
                    </span>
                    <p className="text-sm font-medium text-ink-muted">
                        {t('errors.code', { code: 503 })}
                    </p>
                    <h1 className="text-2xl leading-snug font-bold text-ink sm:text-3xl">
                        {t('settings.maintenancePage.title')}
                    </h1>
                    <p className="text-lg leading-8 whitespace-pre-line text-ink-muted">
                        {message ?? t('errors.503.body')}
                    </p>
                    <p className="text-base text-ink-muted">
                        {t('settings.maintenancePage.thanks')}
                    </p>
                    {isGuest ? null : (
                        <Link
                            href={authNav.logout}
                            method="post"
                            as="button"
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            {t('nav.logout')}
                        </Link>
                    )}
                </CardBody>
            </Card>
        </>
    );
}

Maintenance.layout = (page: ReactNode) => <AuthLayout>{page}</AuthLayout>;
