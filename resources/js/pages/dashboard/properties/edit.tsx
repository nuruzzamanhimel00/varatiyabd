import { CalendarClock } from 'lucide-react';
import type { ReactNode } from 'react';
import { PageTitle } from '@/components/PageTitle';
import { PropertyWizard } from '@/components/property-form/PropertyWizard';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { DashboardLayout } from '@/layouts';
import { formatDate } from '@/lib/format';
import type { PropertyFormPageProps } from '@/types/seller-property';

export default function EditProperty(props: PropertyFormPageProps) {
    const t = useT();
    const { locale } = useLocale();
    const expiresAt = props.property?.expires_at ?? null;

    return (
        <>
            <PageTitle title={t('properties.edit.title')} />
            <div className="mx-auto max-w-4xl space-y-6">
                <header className="space-y-2">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl font-bold text-ink">
                            {t('properties.edit.title')}
                        </h1>
                        <StatusBadge status={props.status} />
                    </div>
                    {props.property ? (
                        <p className="text-base text-ink-muted">
                            {props.property.title}
                        </p>
                    ) : null}
                    {expiresAt && props.status === 'approved' ? (
                        <p className="flex items-center gap-2 text-sm text-ink-muted">
                            <CalendarClock
                                aria-hidden="true"
                                className="size-4"
                            />
                            {t('properties.edit.expiresOn', {
                                date: formatDate(expiresAt, locale),
                            })}
                        </p>
                    ) : null}
                </header>
                <PropertyWizard {...props} />
            </div>
        </>
    );
}

EditProperty.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
