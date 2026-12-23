import { usePage } from '@inertiajs/react';
import {
    Bell,
    Building2,
    CalendarCheck,
    Heart,
    LayoutDashboard,
    LifeBuoy,
    MessageSquare,
    SearchCheck,
    Star,
    UserRound,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { LanguageSwitcher } from '@/components/layout/LanguageSwitcher';
import { Logo } from '@/components/layout/Logo';
import { NotificationBell } from '@/components/layout/NotificationBell';
import { SidebarLink } from '@/components/layout/SidebarLink';
import { MAIN_CONTENT_ID, SkipLink } from '@/components/layout/SkipLink';
import { UserMenu } from '@/components/layout/UserMenu';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { FlashToasts } from '@/components/ui/Toast';
import { useAuth } from '@/hooks/useAuth';
import { useDocumentLang } from '@/hooks/useDocumentLang';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { authNav, dashboardNav, isActivePath } from '@/lib/nav';
import { cn } from '@/lib/utils';

export type DashboardLayoutProps = {
    children: ReactNode;
    /** Unread badge for the bell; defaults to the shared `unreadNotifications` prop. */
    unreadNotifications?: number;
    /** Optional content for the top bar on large screens (breadcrumb, search). */
    topBarSlot?: ReactNode;
};

const navItems = [
    {
        href: dashboardNav.dashboard,
        labelKey: 'nav.user.dashboard',
        icon: LayoutDashboard,
    },
    {
        href: dashboardNav.myProperties,
        labelKey: 'nav.user.properties',
        icon: Building2,
    },
    {
        href: dashboardNav.inquiries,
        labelKey: 'nav.user.inquiries',
        icon: MessageSquare,
    },
    {
        href: dashboardNav.favourites,
        labelKey: 'nav.user.favourites',
        icon: Heart,
    },
    {
        href: dashboardNav.profile,
        labelKey: 'nav.user.profile',
        icon: UserRound,
    },
] as const;

/** Sidebar-only extras; on phones they are reached from the account menu. */
const secondaryNavItems = [
    {
        href: dashboardNav.visits,
        labelKey: 'nav.user.visits',
        icon: CalendarCheck,
    },
    {
        href: dashboardNav.savedSearches,
        labelKey: 'nav.user.savedSearches',
        icon: SearchCheck,
    },
    {
        href: dashboardNav.support,
        labelKey: 'nav.user.support',
        icon: LifeBuoy,
    },
] as const;

/**
 * Signed-in user area. Desktop (lg+): left sidebar + top bar. Mobile: top bar
 * (logo, language, bell, account) and a fixed bottom tab bar with the five
 * primary destinations. Notifications live in the bell (top bar), including
 * the unread badge. Visibility of items is cosmetic; the backend enforces
 * access. Use as `Page.layout = (page) => <DashboardLayout>{page}</DashboardLayout>`.
 */
export function DashboardLayout({
    children,
    unreadNotifications,
    topBarSlot,
}: DashboardLayoutProps) {
    useDocumentLang();

    const t = useT();
    const { locale } = useLocale();
    const { url, props } = usePage();
    const { user } = useAuth();
    const unread = unreadNotifications ?? props.unreadNotifications;
    const reviewsNav =
        props.settings.reviews.enabled && user?.roles.includes('seller')
            ? ([
                  {
                      href: dashboardNav.reviews,
                      labelKey: 'nav.user.reviews',
                      icon: Star,
                  },
              ] as const)
            : [];

    return (
        <div className="min-h-dvh bg-surface-muted lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
            <SkipLink />

            <aside className="sticky top-0 hidden h-dvh flex-col gap-6 border-r border-line bg-surface px-4 py-5 lg:flex">
                <Logo />
                <nav
                    aria-label={t('nav.dashboardMenu')}
                    className="flex-1 space-y-1 overflow-y-auto"
                >
                    {navItems.map(({ href, labelKey, icon: Icon }) => (
                        <SidebarLink
                            key={href}
                            href={href}
                            active={isActivePath(url, href)}
                            icon={<Icon aria-hidden="true" />}
                        >
                            {t(labelKey)}
                        </SidebarLink>
                    ))}
                    {[...secondaryNavItems, ...reviewsNav].map(
                        ({ href, labelKey, icon: Icon }) => (
                            <SidebarLink
                                key={href}
                                href={href}
                                active={isActivePath(url, href)}
                                icon={<Icon aria-hidden="true" />}
                            >
                                {t(labelKey)}
                            </SidebarLink>
                        ),
                    )}
                    <SidebarLink
                        href={dashboardNav.notifications}
                        active={isActivePath(url, dashboardNav.notifications)}
                        icon={<Bell aria-hidden="true" />}
                        trailing={
                            unread > 0 ? (
                                <span className="inline-flex min-w-6 items-center justify-center rounded-full bg-danger-solid px-1.5 text-xs leading-6 font-semibold text-white tabular-nums">
                                    <span className="sr-only">
                                        {t('notifications.unreadCount', {
                                            count: unread,
                                        })}
                                    </span>
                                    <span aria-hidden="true">
                                        {unread > 99
                                            ? '99+'
                                            : localizeDigits(unread, locale)}
                                    </span>
                                </span>
                            ) : undefined
                        }
                    >
                        {t('nav.user.notifications')}
                    </SidebarLink>
                </nav>
                <LanguageSwitcher />
            </aside>

            <div className="flex min-w-0 flex-col">
                <header className="sticky top-0 z-30 border-b border-line bg-surface">
                    <div className="flex h-16 items-center gap-2 px-4 sm:px-6 lg:px-8">
                        <Logo className="lg:hidden" />
                        <div className="hidden min-w-0 flex-1 lg:block">
                            {topBarSlot}
                        </div>
                        <div className="ml-auto flex items-center gap-1.5 sm:gap-2">
                            <LanguageSwitcher className="hidden sm:block lg:hidden" />
                            <NotificationBell count={unread} />
                            {user ? (
                                <UserMenu user={user} />
                            ) : (
                                <ButtonLink
                                    href={authNav.login}
                                    variant="outline"
                                    size="sm"
                                >
                                    {t('nav.login')}
                                </ButtonLink>
                            )}
                        </div>
                    </div>
                </header>

                <main
                    id={MAIN_CONTENT_ID}
                    tabIndex={-1}
                    className="flex-1 px-4 py-6 pb-28 focus:outline-none sm:px-6 lg:px-8 lg:pb-8"
                >
                    {children}
                </main>
            </div>

            <nav
                aria-label={t('nav.dashboardMenu')}
                className="pb-safe fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface lg:hidden"
            >
                <ul className="grid grid-cols-5">
                    {navItems.map(({ href, labelKey, icon: Icon }) => {
                        const active = isActivePath(url, href);

                        return (
                            <li key={href}>
                                <AppLink
                                    href={href}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'flex min-h-16 flex-col items-center justify-center gap-0.5 px-1 py-1.5 text-center text-sm leading-6 font-medium transition-colors duration-150',
                                        active
                                            ? 'text-brand-700'
                                            : 'text-ink-muted hover:text-ink',
                                    )}
                                >
                                    <span
                                        className={cn(
                                            'flex h-7 w-12 items-center justify-center rounded-pill',
                                            active && 'bg-brand-100',
                                        )}
                                    >
                                        <Icon
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    </span>
                                    <span className="line-clamp-2">
                                        {t(labelKey)}
                                    </span>
                                </AppLink>
                            </li>
                        );
                    })}
                </ul>
            </nav>

            <FlashToasts aboveBottomNav />
        </div>
    );
}
