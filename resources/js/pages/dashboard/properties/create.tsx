import type { ReactNode } from 'react';
import { PageTitle } from '@/components/PageTitle';
import { PropertyWizard } from '@/components/property-form/PropertyWizard';
import { useT } from '@/hooks/useT';
import { DashboardLayout } from '@/layouts';
import type { PropertyFormPageProps } from '@/types/seller-property';

export default function CreateProperty(props: PropertyFormPageProps) {
    const t = useT();

    return (
        <>
            <PageTitle title={t('properties.create.title')} />
            <div className="mx-auto max-w-4xl space-y-6">
                <header>
                    <h1 className="text-2xl font-bold text-ink">
                        {t('properties.create.title')}
                    </h1>
                    <p className="mt-1 text-base text-ink-muted">
                        {t('properties.create.intro')}
                    </p>
                </header>
                <PropertyWizard {...props} />
            </div>
        </>
    );
}

CreateProperty.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
