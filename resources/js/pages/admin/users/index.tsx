import { Form, router } from '@inertiajs/react';
import { BadgeCheck, MailWarning, Search, UsersRound } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { PageTitle } from '@/components/PageTitle';
import {
    Badge,
    Button,
    EmptyState,
    Input,
    Pagination,
    Skeleton,
    StatusBadge,
} from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { formatDate, formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/admin/users';
import type { PaginatorLink } from '@/types/pagination';
import type { UserRole, UserStatus } from '@/types/auth';
import { useLocalizedUrl } from '../../auth/partials/useLocalizedUrl';

type AdminUserRow = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    status: UserStatus;
    roles: UserRole[];
    email_verified: boolean;
    created_at: string | null;
};

type UsersIndexProps = {
    users: { data: AdminUserRow[]; links: PaginatorLink[] };
    filters: { status: UserStatus | null; q: string };
    counts: Record<UserStatus, number>;
    statuses: UserStatus[];
};

export default function UsersIndex({
    users,
    filters,
    counts,
    statuses,
}: UsersIndexProps) {
    const t = useT();
    const { locale } = useLocale();
    const localized = useLocalizedUrl();
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const stopStart = router.on('start', () => setLoading(true));
        const stopFinish = router.on('finish', () => setLoading(false));

        return () => {
            stopStart();
            stopFinish();
        };
    }, []);

    const total = Object.values(counts).reduce((sum, value) => sum + value, 0);
    const tabs: { key: UserStatus | null; count: number }[] = [
        { key: null, count: total },
        ...statuses.map((status) => ({ key: status, count: counts[status] })),
    ];

    return (
        <div className="space-y-6 p-4 sm:p-6 lg:p-8">
            <PageTitle title={t('admin.users.title')} />

            <header className="space-y-1">
                <h1 className="text-2xl font-bold text-ink">
                    {t('admin.users.title')}
                </h1>
                <p className="text-base text-ink-muted">
                    {t('admin.users.subtitle')}
                </p>
            </header>

            <nav aria-label={t('admin.users.filterByStatus')}>
                <ul className="flex flex-wrap gap-2">
                    {tabs.map((tab) => {
                        const active = (filters.status ?? null) === tab.key;
                        const query: Record<string, string> = {};

                        if (tab.key) {
                            query.status = tab.key;
                        }

                        if (filters.q) {
                            query.q = filters.q;
                        }

                        return (
                            <li key={tab.key ?? 'all'}>
                                <AppLink
                                    href={index.url({ query })}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'inline-flex min-h-11 items-center gap-2 rounded-pill border px-4 text-base font-medium transition-colors',
                                        active
                                            ? 'border-brand-600 bg-brand-600 text-white'
                                            : 'border-line-strong bg-surface text-ink hover:bg-surface-sunken',
                                    )}
                                >
                                    {tab.key
                                        ? t(`status.${tab.key}`)
                                        : t('admin.users.all')}
                                    <span className="tabular-nums">
                                        {formatNumber(tab.count, locale)}
                                    </span>
                                </AppLink>
                            </li>
                        );
                    })}
                </ul>
            </nav>

            <Form
                action={localized(index.url())}
                method="get"
                className="flex max-w-xl gap-2"
                role="search"
            >
                <label htmlFor="user-search" className="sr-only">
                    {t('admin.users.search')}
                </label>
                {filters.status ? (
                    <input type="hidden" name="status" value={filters.status} />
                ) : null}
                <Input
                    id="user-search"
                    name="q"
                    type="search"
                    defaultValue={filters.q}
                    placeholder={t('admin.users.searchPlaceholder')}
                    leadingIcon={<Search />}
                    wrapperClassName="flex-1"
                />
                <Button type="submit">{t('common.search')}</Button>
            </Form>

            <section aria-busy={loading} aria-label={t('admin.users.title')}>
                {loading ? (
                    <div className="space-y-2">
                        {Array.from({ length: 5 }, (_, i) => (
                            <Skeleton key={i} className="h-14 w-full" />
                        ))}
                    </div>
                ) : users.data.length === 0 ? (
                    <EmptyState
                        icon={<UsersRound />}
                        title={t('admin.users.empty')}
                        description={t('admin.users.emptyHint')}
                    />
                ) : (
                    <div
                        role="region"
                        aria-label={t('admin.users.title')}
                        tabIndex={0}
                        className="relative overflow-x-auto rounded-card border border-line bg-surface shadow-card"
                    >
                        <table className="w-full min-w-176 text-left text-base">
                            <thead className="border-b border-line bg-surface-sunken text-sm text-ink-muted">
                                <tr>
                                    <Th>{t('admin.users.col.user')}</Th>
                                    <Th>{t('admin.users.col.contact')}</Th>
                                    <Th>{t('admin.users.col.roles')}</Th>
                                    <Th>{t('admin.users.col.status')}</Th>
                                    <Th>{t('admin.users.col.joined')}</Th>
                                    <Th>
                                        <span className="sr-only">
                                            {t('admin.users.col.actions')}
                                        </span>
                                    </Th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-line">
                                {users.data.map((user) => (
                                    <tr key={user.id}>
                                        <th
                                            scope="row"
                                            className="px-4 py-3 font-semibold text-ink"
                                        >
                                            {user.name}
                                        </th>
                                        <td className="px-4 py-3">
                                            <p className="break-all">
                                                {user.email}
                                            </p>
                                            <p className="text-sm text-ink-muted">
                                                {user.phone}
                                            </p>
                                            {user.email_verified ? (
                                                <Badge
                                                    tone="success"
                                                    icon={
                                                        <BadgeCheck aria-hidden="true" />
                                                    }
                                                    className="mt-1"
                                                >
                                                    {t(
                                                        'admin.users.emailVerified',
                                                    )}
                                                </Badge>
                                            ) : (
                                                <Badge
                                                    tone="warning"
                                                    icon={
                                                        <MailWarning aria-hidden="true" />
                                                    }
                                                    className="mt-1"
                                                >
                                                    {t(
                                                        'admin.users.emailUnverified',
                                                    )}
                                                </Badge>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-ink-muted">
                                            {user.roles
                                                .map((role) =>
                                                    t(`role.${role}`),
                                                )
                                                .join(', ')}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge status={user.status} />
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap text-ink-muted">
                                            {user.created_at
                                                ? formatDate(
                                                      user.created_at,
                                                      locale,
                                                  )
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <AppLink
                                                href={show.url(user.id)}
                                                className="inline-flex min-h-11 min-w-11 items-center justify-center font-semibold text-brand-700 underline-offset-4 hover:underline"
                                            >
                                                {t('admin.users.view')}
                                                <span className="sr-only">
                                                    {' '}
                                                    {user.name}
                                                </span>
                                            </AppLink>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>

            <Pagination links={users.links} />
        </div>
    );
}

function Th({ children }: { children: ReactNode }) {
    return (
        <th scope="col" className="px-4 py-3 font-medium">
            {children}
        </th>
    );
}

UsersIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
