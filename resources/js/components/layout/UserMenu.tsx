import { Link } from '@inertiajs/react';
import {
    CalendarCheck,
    ChevronDown,
    LayoutDashboard,
    LifeBuoy,
    LogOut,
    SearchCheck,
    Settings,
    ShieldCheck,
    UserRound,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { LanguageSwitcher } from '@/components/layout/LanguageSwitcher';
import { Avatar } from '@/components/ui/Avatar';
import { Dropdown } from '@/components/ui/Dropdown';
import { useAuth } from '@/hooks/useAuth';
import { useT } from '@/hooks/useT';
import { adminNav, authNav, dashboardNav } from '@/lib/nav';
import { cn } from '@/lib/utils';
import type { SharedUser } from '@/types/auth';

export type UserMenuProps = {
    user: SharedUser;
    /** Show the name next to the avatar (hide on phones). */
    showName?: boolean;
    className?: string;
};

const itemClass =
    'flex min-h-11 w-full items-center gap-3 rounded-control px-3 py-2 text-left text-base text-ink transition-colors hover:bg-surface-sunken [&>svg]:size-5 [&>svg]:text-ink-subtle';

function MenuLink({
    href,
    icon,
    children,
    onNavigate,
}: {
    href: string;
    icon: ReactNode;
    children: ReactNode;
    onNavigate: () => void;
}) {
    return (
        <AppLink href={href} className={itemClass} onClick={onNavigate}>
            {icon}
            {children}
        </AppLink>
    );
}

/**
 * Account menu: avatar + name toggle, then dashboard / profile / settings and
 * logout. Admin shortcut appears only for the admin role (cosmetic; the
 * backend enforces access). Logout is a POST via Inertia.
 */
export function UserMenu({ user, showName = true, className }: UserMenuProps) {
    const t = useT();
    const { hasRole } = useAuth();

    return (
        <Dropdown
            label={t('nav.user.menu')}
            triggerClassName={cn('pr-2 pl-1', className)}
            trigger={
                <>
                    <Avatar name={user.name} src={user.avatar_url} size="sm" />
                    {showName ? (
                        <span className="hidden max-w-32 truncate text-base font-medium 2xl:inline">
                            {user.name}
                        </span>
                    ) : null}
                    <ChevronDown
                        aria-hidden="true"
                        className="size-4 text-ink-subtle"
                    />
                </>
            }
        >
            {(close) => (
                <>
                    <div className="border-b border-line px-3 py-2">
                        <p className="truncate text-base font-semibold text-ink">
                            {user.name}
                        </p>
                        <p className="truncate text-sm text-ink-muted">
                            {user.email}
                        </p>
                    </div>
                    <div className="py-1">
                        <MenuLink
                            onNavigate={close}
                            href={dashboardNav.dashboard}
                            icon={<LayoutDashboard aria-hidden="true" />}
                        >
                            {t('nav.user.dashboard')}
                        </MenuLink>
                        <MenuLink
                            onNavigate={close}
                            href={dashboardNav.profile}
                            icon={<UserRound aria-hidden="true" />}
                        >
                            {t('nav.user.profile')}
                        </MenuLink>
                        <div className="lg:hidden">
                            <MenuLink
                                onNavigate={close}
                                href={dashboardNav.visits}
                                icon={<CalendarCheck aria-hidden="true" />}
                            >
                                {t('nav.user.visits')}
                            </MenuLink>
                            <MenuLink
                                onNavigate={close}
                                href={dashboardNav.savedSearches}
                                icon={<SearchCheck aria-hidden="true" />}
                            >
                                {t('nav.user.savedSearches')}
                            </MenuLink>
                            <MenuLink
                                onNavigate={close}
                                href={dashboardNav.support}
                                icon={<LifeBuoy aria-hidden="true" />}
                            >
                                {t('nav.user.support')}
                            </MenuLink>
                        </div>
                        <MenuLink
                            onNavigate={close}
                            href={dashboardNav.settings}
                            icon={<Settings aria-hidden="true" />}
                        >
                            {t('nav.user.settings')}
                        </MenuLink>
                        {hasRole('admin') ? (
                            <MenuLink
                                onNavigate={close}
                                href={adminNav.dashboard}
                                icon={<ShieldCheck aria-hidden="true" />}
                            >
                                {t('nav.admin.panel')}
                            </MenuLink>
                        ) : null}
                    </div>
                    <div className="border-t border-line px-1.5 py-2 sm:hidden">
                        <LanguageSwitcher />
                    </div>
                    <div className="border-t border-line pt-1">
                        <Link
                            href={authNav.logout}
                            method="post"
                            as="button"
                            className={itemClass}
                        >
                            <LogOut aria-hidden="true" />
                            {t('nav.logout')}
                        </Link>
                    </div>
                </>
            )}
        </Dropdown>
    );
}
