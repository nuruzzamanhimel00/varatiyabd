import { usePage } from '@inertiajs/react';
import {
    BarChart3,
    Building2,
    CalendarCheck,
    FileText,
    Flag,
    House,
    Landmark,
    LayoutDashboard,
    LayoutGrid,
    LifeBuoy,
    Mail,
    MailCheck,
    MapPin,
    Menu,
    PanelTop,
    ScrollText,
    Settings,
    Star,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { LanguageSwitcher } from '@/components/layout/LanguageSwitcher';
import { Logo } from '@/components/layout/Logo';
import { MaintenanceBanner } from '@/components/layout/MaintenanceBanner';
import { NotificationBell } from '@/components/layout/NotificationBell';
import { SidebarLink } from '@/components/layout/SidebarLink';
import { MAIN_CONTENT_ID, SkipLink } from '@/components/layout/SkipLink';
import { UserMenu } from '@/components/layout/UserMenu';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Dialog } from '@/components/ui/Dialog';
import { FlashToasts } from '@/components/ui/Toast';
import { useAuth } from '@/hooks/useAuth';
import { useDocumentLang } from '@/hooks/useDocumentLang';
import { useT } from '@/hooks/useT';
import { ADMIN_LOCALIZED, adminNav, isActivePath } from '@/lib/nav';

export type AdminLayoutProps = {
    children: ReactNode;
    /** Unread badge for the bell; defaults to the shared `unreadNotifications` prop. */
    unreadNotifications?: number;
    /** Optional content for the top bar (breadcrumb, search). */
    topBarSlot?: ReactNode;
};

const navItems = [
    {
        href: adminNav.dashboard,
        labelKey: 'nav.admin.dashboard',
        icon: LayoutDashboard,
    },
    {
        href: adminNav.analytics,
        labelKey: 'nav.admin.analytics',
        icon: BarChart3,
    },
    { href: adminNav.users, labelKey: 'nav.admin.users', icon: Users },
    {
        href: adminNav.properties,
        labelKey: 'nav.admin.properties',
        icon: Building2,
    },
    {
        href: adminNav.categories,
        labelKey: 'nav.admin.categories',
        icon: LayoutGrid,
    },
    { href: adminNav.locations, labelKey: 'nav.admin.locations', icon: MapPin },
    { href: adminNav.places, labelKey: 'nav.admin.places', icon: Landmark },
    { href: adminNav.reports, labelKey: 'nav.admin.reports', icon: Flag },
    {
        href: adminNav.visits,
        labelKey: 'nav.admin.visits',
        icon: CalendarCheck,
    },
    {
        href: adminNav.support,
        labelKey: 'nav.admin.support',
        icon: LifeBuoy,
    },
    {
        href: adminNav.contactMessages,
        labelKey: 'nav.admin.contactMessages',
        icon: Mail,
    },
    {
        href: adminNav.homepage,
        labelKey: 'nav.admin.homepage',
        icon: House,
    },
    {
        href: adminNav.pageBanners,
        labelKey: 'nav.admin.pageBanners',
        icon: PanelTop,
    },
    { href: adminNav.pages, labelKey: 'nav.admin.pages', icon: FileText },
    {
        href: adminNav.emailTemplates,
        labelKey: 'nav.admin.emailTemplates',
        icon: MailCheck,
    },
    {
        href: adminNav.emailLogs,
        labelKey: 'nav.admin.emailLogs',
        icon: ScrollText,
    },
    { href: adminNav.reviews, labelKey: 'nav.admin.reviews', icon: Star },
    { href: adminNav.settings, labelKey: 'nav.admin.settings', icon: Settings },
] as const;

/**
 * Admin panel shell: deep-navy sidebar (lg+) with a green active pill, a
 * drawer on smaller screens (hamburger, focus trapped via Dialog), and a top
 * bar with the admin badge, language switch, notifications and account menu.
 * Access control is enforced by the backend; this layout only presents it.
 * Use as `Page.layout = (page) => <AdminLayout>{page}</AdminLayout>`.
 */
export function AdminLayout({
    children,
    unreadNotifications,
    topBarSlot,
}: AdminLayoutProps) {
    useDocumentLang();

    const t = useT();
    const { url, props } = usePage();
    const { user } = useAuth();
    const [drawerOpen, setDrawerOpen] = useState(false);
    const unread = unreadNotifications ?? props.unreadNotifications;

    const links = (onNavigate?: () => void) =>
        navItems.map(({ href, labelKey, icon: Icon }) => (
            <SidebarLink
                key={href}
                href={href}
                tone="dark"
                localize={ADMIN_LOCALIZED}
                active={isActivePath(url, href)}
                icon={<Icon aria-hidden="true" />}
                onNavigate={onNavigate}
            >
                {t(labelKey)}
            </SidebarLink>
        ));

    return (
        <div className="min-h-dvh bg-surface-muted lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
            <SkipLink />

            <aside className="sticky top-0 hidden h-dvh flex-col gap-6 bg-navy-900 px-4 py-5 lg:flex">
                <div className="flex items-center justify-between gap-2">
                    <Logo
                        tone="dark"
                        href={adminNav.dashboard}
                        localize={ADMIN_LOCALIZED}
                    />
                    <Badge tone="accent">{t('nav.admin.badge')}</Badge>
                </div>
                <nav
                    aria-label={t('nav.admin.panel')}
                    className="flex-1 space-y-1 overflow-y-auto"
                >
                    {links()}
                </nav>
            </aside>

            <Dialog
                open={drawerOpen}
                onClose={() => setDrawerOpen(false)}
                title={t('nav.admin.panel')}
                placement="left"
                tone="dark"
                hideTitle
            >
                <div className="mb-4 flex items-center justify-between gap-2">
                    <Logo
                        tone="dark"
                        href={adminNav.dashboard}
                        localize={ADMIN_LOCALIZED}
                    />
                    <Badge tone="accent">{t('nav.admin.badge')}</Badge>
                </div>
                <nav aria-label={t('nav.admin.panel')} className="space-y-1">
                    {links(() => setDrawerOpen(false))}
                </nav>
            </Dialog>

            <div className="flex min-w-0 flex-col">
                <MaintenanceBanner />
                <header className="sticky top-0 z-30 border-b border-line bg-surface">
                    <div className="flex h-16 items-center gap-2 px-4 sm:px-6 lg:px-8">
                        <Button
                            variant="ghost"
                            size="icon"
                            className="lg:hidden"
                            aria-label={t('nav.openMenu')}
                            aria-expanded={drawerOpen}
                            aria-haspopup="dialog"
                            onClick={() => setDrawerOpen(true)}
                        >
                            <Menu aria-hidden="true" className="size-6" />
                        </Button>
                        <Badge tone="accent" className="lg:hidden">
                            {t('nav.admin.badge')}
                        </Badge>
                        <div className="hidden min-w-0 flex-1 lg:block">
                            {topBarSlot}
                        </div>
                        <div className="ml-auto flex items-center gap-1.5 sm:gap-2">
                            {ADMIN_LOCALIZED ? (
                                <LanguageSwitcher className="hidden sm:block" />
                            ) : null}
                            <NotificationBell
                                count={unread}
                                localize={ADMIN_LOCALIZED}
                            />
                            {user ? <UserMenu user={user} /> : null}
                        </div>
                    </div>
                </header>

                <main
                    id={MAIN_CONTENT_ID}
                    tabIndex={-1}
                    className="flex-1 px-4 py-6 focus:outline-none sm:px-6 lg:px-8"
                >
                    {children}
                </main>
            </div>

            <FlashToasts />
        </div>
    );
}
