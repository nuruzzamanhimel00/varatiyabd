import { usePage } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import type { ReactNode } from 'react';
import { BuyerSection } from '@/components/dashboard/BuyerSection';
import { SellerSection } from '@/components/dashboard/SellerSection';
import { PageTitle } from '@/components/PageTitle';
import { Alert, ButtonLink } from '@/components/ui';
import { useAuth } from '@/hooks/useAuth';
import { useT } from '@/hooks/useT';
import { DashboardLayout } from '@/layouts';
import { adminNav } from '@/lib/nav';
import type {
    BuyerOverview,
    DashboardSections,
    SellerOverview,
} from '@/types/dashboard';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    sections: DashboardSections;
    seller: SellerOverview | null;
    buyer: BuyerOverview | null;
}>;

/** Role-aware home: seller and buyer sections stack for users with both roles. */
export default function Dashboard() {
    const t = useT();
    const { user } = useAuth();
    const { sections, seller, buyer } = usePage<Props>().props;

    return (
        <div className="mx-auto max-w-7xl space-y-10 p-4 sm:p-6 lg:p-8">
            <PageTitle title={t('dashboard.title')} />

            <header className="space-y-1">
                <h1 className="text-2xl font-bold text-ink">
                    {t('dashboard.greeting', { name: user?.name ?? '' })}
                </h1>
                <p className="text-base text-ink-muted">
                    {t('dashboard.subtitle')}
                </p>
            </header>

            {sections.admin ? (
                <Alert
                    tone="info"
                    title={t('dashboard.admin.title')}
                    className="flex flex-col gap-3"
                >
                    <p>{t('dashboard.admin.body')}</p>
                    <ButtonLink
                        href={adminNav.dashboard}
                        variant="outline"
                        size="sm"
                        className="self-start"
                        leadingIcon={
                            <ShieldCheck
                                aria-hidden="true"
                                className="size-4"
                            />
                        }
                    >
                        {t('dashboard.admin.open')}
                    </ButtonLink>
                </Alert>
            ) : null}

            {sections.seller && seller ? (
                <SellerSection overview={seller} />
            ) : null}
            {sections.buyer && buyer ? <BuyerSection overview={buyer} /> : null}
        </div>
    );
}

Dashboard.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
