import { router, usePage } from '@inertiajs/react';
import { Bookmark } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { PageTitle } from '@/components/PageTitle';
import { SavedSearchCard } from '@/components/saved-searches/SavedSearchCard';
import { Alert } from '@/components/ui/Alert';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { Skeleton } from '@/components/ui/Skeleton';
import { useT } from '@/hooks/useT';
import { publicNav } from '@/lib/nav';
import { DashboardLayout } from '@/layouts';
import { destroy } from '@/routes/saved-searches';
import type { SavedSearchRow } from '@/types/saved-searches';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{ savedSearches: SavedSearchRow[]; limit: number }>;

export default function SavedSearchesIndex() {
    const t = useT();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { savedSearches, limit } = usePage<Props>().props;
    const [deleting, setDeleting] = useState<SavedSearchRow | null>(null);
    const [deleteBusy, setDeleteBusy] = useState(false);
    const [failed, setFailed] = useState(false);

    const confirmDelete = () => {
        if (deleting === null) {
            return;
        }

        setDeleteBusy(true);
        setFailed(false);

        router.delete(localize(destroy(deleting.id).url), {
            preserveScroll: true,
            onError: () => setFailed(true),
            onNetworkError: () => setFailed(true),
            onFinish: () => {
                setDeleteBusy(false);
                setDeleting(null);
            },
        });
    };

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="grid gap-4 lg:grid-cols-2">
                {[0, 1].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-56 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (savedSearches.length === 0) {
        content = (
            <EmptyState
                icon={<Bookmark />}
                title={t('savedSearches.empty.title')}
                description={t('savedSearches.empty.body')}
                action={
                    <ButtonLink href={publicNav.properties}>
                        {t('savedSearches.empty.action')}
                    </ButtonLink>
                }
            />
        );
    } else {
        content = (
            <>
                <h2 className="sr-only">{t('savedSearches.list.label')}</h2>
                <ul className="grid gap-4 lg:grid-cols-2">
                    {savedSearches.map((search) => (
                        <SavedSearchCard
                            key={search.id}
                            search={search}
                            onDelete={setDeleting}
                            onFailed={() => setFailed(true)}
                            onSucceeded={() => setFailed(false)}
                        />
                    ))}
                </ul>
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('savedSearches.title')} />
            <div className="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('savedSearches.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('savedSearches.subtitle')}
                    {savedSearches.length > 0
                        ? ` ${t('savedSearches.count', {
                              count: savedSearches.length,
                              limit,
                          })}`
                        : ''}
                </p>

                {failed ? (
                    <Alert
                        tone="danger"
                        className="mt-4"
                        onDismiss={() => setFailed(false)}
                    >
                        {t('savedSearches.error.action')}
                    </Alert>
                ) : null}

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>

            <ConfirmDialog
                open={deleting !== null}
                onClose={() => setDeleting(null)}
                onConfirm={confirmDelete}
                title={t('savedSearches.delete.title', {
                    name: deleting?.name ?? '',
                })}
                description={t('savedSearches.delete.body')}
                confirmLabel={t('savedSearches.delete.confirm')}
                destructive
                loading={deleteBusy}
            />
        </>
    );
}

SavedSearchesIndex.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
