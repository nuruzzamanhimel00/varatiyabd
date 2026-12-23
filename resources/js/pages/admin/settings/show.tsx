import type { ReactNode } from 'react';
import { PageTitle } from '@/components/PageTitle';
import { AdminLayout } from '@/layouts';

export default function AdminSettingsShow() {
    return <PageTitle title="Settings" />;
}

AdminSettingsShow.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
