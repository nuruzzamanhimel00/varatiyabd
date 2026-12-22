import { router, usePage } from '@inertiajs/react';
import { BellOff, CheckCheck } from 'lucide-react';
import type { ReactNode } from 'react';
import { NotificationItem } from '@/components/engagement/NotificationItem';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { usePageLoading } from '@/components/engagement/usePageLoading';
import { AppLink } from '@/components/AppLink';
import { PageTitle } from '@/components/PageTitle';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { Pagination } from '@/components/ui/Pagination';
import { Skeleton } from '@/components/ui/Skeleton';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import { DashboardLayout } from '@/layouts';
import { index, readAll } from '@/routes/notifications';
import type { NotificationRow, PaginatedData } from '@/types/engagement';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    notifications: PaginatedData<NotificationRow>;
    filter: 'all' | 'unread';
}>;

export default function NotificationsIndex() {
    const t = useT();
    const localize = useLocalizedUrl();
    const loading = usePageLoading();
    const { notifications, filter, unreadNotifications } =
        usePage<Props>().props;

    const markAll = () => {
        router.post(
            localize(readAll().url),
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    const filters = [
        {
            id: 'all' as const,
            label: t('engagement.notificationCentre.filter.all'),
            href: index.url(),
        },
        {
            id: 'unread' as const,
            label: t('engagement.notificationCentre.filter.unread'),
            href: index.url({ query: { filter: 'unread' } }),
        },
    ];

    let content: ReactNode;

    if (loading) {
        content = (
            <ul aria-hidden="true" className="space-y-3">
                {[0, 1, 2, 3].map((item) => (
                    <li key={item}>
                        <Skeleton className="h-24 w-full" />
                    </li>
                ))}
            </ul>
        );
    } else if (notifications.data.length === 0) {
        content = (
            <EmptyState
                icon={<BellOff />}
                title={t('engagement.notificationCentre.empty.title')}
                description={t(
                    filter === 'unread'
                        ? 'engagement.notificationCentre.empty.unread'
                        : 'engagement.notificationCentre.empty.all',
                )}
            />
        );
    } else {
        content = (
            <>
                <ul className="space-y-3">
                    {notifications.data.map((notification) => (
                        <NotificationItem
                            key={notification.id}
                            notification={notification}
                        />
                    ))}
                </ul>
                <Pagination
                    links={notifications.links}
                    preserveScroll
                    className="mt-8"
                />
            </>
        );
    }

    return (
        <>
            <PageTitle title={t('engagement.notificationCentre.title')} />
            <div className="mx-auto max-w-3xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                            {t('engagement.notificationCentre.title')}
                        </h1>
                        <p className="mt-1 text-base text-ink-muted">
                            {t('engagement.notificationCentre.subtitle')}
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        leadingIcon={
                            <CheckCheck aria-hidden="true" className="size-5" />
                        }
                        disabled={unreadNotifications === 0}
                        onClick={markAll}
                    >
                        {t('engagement.notificationCentre.markAll')}
                    </Button>
                </div>

                <nav
                    aria-label={t('engagement.notificationCentre.filter.label')}
                    className="mt-6 flex gap-1 border-b border-line"
                >
                    {filters.map((item) => (
                        <AppLink
                            key={item.id}
                            href={item.href}
                            aria-current={
                                filter === item.id ? 'page' : undefined
                            }
                            className={cn(
                                '-mb-px inline-flex min-h-11 items-center border-b-2 px-4 text-base font-medium transition-colors',
                                filter === item.id
                                    ? 'border-brand-600 text-brand-800'
                                    : 'border-transparent text-ink-muted hover:text-ink',
                            )}
                        >
                            {item.label}
                        </AppLink>
                    ))}
                </nav>

                <div className="mt-6" aria-busy={loading}>
                    {content}
                </div>
            </div>
        </>
    );
}

NotificationsIndex.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
