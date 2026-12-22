import { Building2, Heart, MessageSquare, UserRound } from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { PageTitle } from '@/components/PageTitle';
import { Card, CardBody } from '@/components/ui';
import { useAuth } from '@/hooks/useAuth';
import { useT } from '@/hooks/useT';
import { DashboardLayout } from '@/layouts';
import { dashboardNav } from '@/lib/nav';

/** Placeholder landing page; the dashboard module replaces it. */
export default function Dashboard() {
    const t = useT();
    const { user, hasRole } = useAuth();

    const links = [
        {
            href: dashboardNav.myProperties,
            label: t('nav.user.properties'),
            icon: <Building2 aria-hidden="true" className="size-6" />,
            show: hasRole('seller'),
        },
        {
            href: dashboardNav.inquiries,
            label: t('nav.user.inquiries'),
            icon: <MessageSquare aria-hidden="true" className="size-6" />,
            show: true,
        },
        {
            href: dashboardNav.favourites,
            label: t('nav.user.favourites'),
            icon: <Heart aria-hidden="true" className="size-6" />,
            show: true,
        },
        {
            href: dashboardNav.profile,
            label: t('nav.user.profile'),
            icon: <UserRound aria-hidden="true" className="size-6" />,
            show: true,
        },
    ].filter((item) => item.show);

    return (
        <div className="mx-auto max-w-4xl space-y-6 p-4 sm:p-6 lg:p-8">
            <PageTitle title={t('nav.user.dashboard')} />

            <header className="space-y-1">
                <h1 className="text-2xl font-bold text-ink">
                    {t('dashboard.greeting', { name: user?.name ?? '' })}
                </h1>
                <p className="text-base text-ink-muted">
                    {t('dashboard.subtitle')}
                </p>
            </header>

            <ul className="grid gap-4 sm:grid-cols-2">
                {links.map((item) => (
                    <li key={item.href}>
                        <AppLink
                            href={item.href}
                            className="flex min-h-11 items-center gap-3 rounded-card border border-line bg-surface p-5 text-lg font-semibold text-ink shadow-card transition-shadow hover:shadow-raised"
                        >
                            <span className="flex size-11 items-center justify-center rounded-control bg-brand-50 text-brand-700">
                                {item.icon}
                            </span>
                            {item.label}
                        </AppLink>
                    </li>
                ))}
            </ul>

            <Card>
                <CardBody>
                    <p className="text-base text-ink-muted">
                        {t('dashboard.placeholder')}
                    </p>
                </CardBody>
            </Card>
        </div>
    );
}

Dashboard.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
