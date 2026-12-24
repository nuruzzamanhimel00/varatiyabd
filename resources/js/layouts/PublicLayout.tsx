import { usePage } from '@inertiajs/react';
import { Menu, PlusCircle, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { ConsentBanner } from '@/components/consent/ConsentBanner';
import { CookieSettingsLink } from '@/components/consent/CookieSettingsLink';
import { LanguageSwitcher } from '@/components/layout/LanguageSwitcher';
import { Logo } from '@/components/layout/Logo';
import { MaintenanceBanner } from '@/components/layout/MaintenanceBanner';
import { NotificationBell } from '@/components/layout/NotificationBell';
import { SidebarLink } from '@/components/layout/SidebarLink';
import {
    ContactDetails,
    SocialLinks,
    useSiteContact,
} from '@/components/layout/SiteContact';
import { MAIN_CONTENT_ID, SkipLink } from '@/components/layout/SkipLink';
import { UserMenu } from '@/components/layout/UserMenu';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { Dialog } from '@/components/ui/Dialog';
import { FlashToasts } from '@/components/ui/Toast';
import { useAuth } from '@/hooks/useAuth';
import { useDocumentLang } from '@/hooks/useDocumentLang';
import { useT } from '@/hooks/useT';
import { authNav, dashboardNav, isActivePath, publicNav } from '@/lib/nav';
import { cn } from '@/lib/utils';

export type PublicLayoutProps = {
    children: ReactNode;
    /** Drop the footer (e.g. full-screen map search). */
    hideFooter?: boolean;
    /** Classes for `<main>` (default: none, pages control their own width). */
    mainClassName?: string;
};

const navItems = [
    { href: publicNav.properties, labelKey: 'nav.properties' },
    { href: publicNav.mapSearch, labelKey: 'nav.mapSearch' },
    { href: publicNav.howItWorks, labelKey: 'nav.howItWorks' },
    { href: publicNav.safety, labelKey: 'nav.safety' },
    { href: publicNav.help, labelKey: 'nav.help' },
] as const;

const footerTrust = [
    { href: publicNav.safety, labelKey: 'nav.safety' },
    { href: publicNav.howItWorks, labelKey: 'nav.howItWorks' },
    { href: publicNav.terms, labelKey: 'nav.terms' },
    { href: publicNav.privacy, labelKey: 'nav.privacy' },
] as const;

const footerHelp = [
    { href: publicNav.help, labelKey: 'nav.help' },
    { href: publicNav.faq, labelKey: 'nav.faq' },
    { href: publicNav.contact, labelKey: 'nav.contact' },
    { href: publicNav.about, labelKey: 'nav.about' },
] as const;

/**
 * Public website shell: skip link, sticky header (logo, nav, language switch,
 * login/register or notifications + user menu, "post property" CTA), a mobile
 * drawer under `xl`, `<main id="main-content">`, trust/safety footer, and
 * flash toasts. Use as a persistent layout:
 * `Page.layout = (page) => <PublicLayout>{page}</PublicLayout>`.
 * Header states: logged out / logged in, drawer open / closed.
 */
export function PublicLayout({
    children,
    hideFooter = false,
    mainClassName,
}: PublicLayoutProps) {
    useDocumentLang();

    const t = useT();
    const { url, props } = usePage();
    const { user } = useAuth();
    const [drawerOpen, setDrawerOpen] = useState(false);
    const closeDrawer = () => setDrawerOpen(false);
    const { tagline } = useSiteContact();
    const cmsFooterPages = props.cmsFooterPages ?? [];
    const visibleNavItems = navItems.filter(
        (item) =>
            item.href !== publicNav.mapSearch || props.settings.map.enabled,
    );

    return (
        <div className="flex min-h-dvh flex-col bg-surface-muted">
            <SkipLink />
            <MaintenanceBanner />

            <header className="sticky top-0 z-40 border-b border-line bg-surface">
                <div className="mx-auto flex h-16 max-w-page items-center gap-2 px-4 sm:gap-3 sm:px-6 lg:px-8">
                    <Logo />

                    <nav
                        aria-label={t('nav.main')}
                        className="ml-4 hidden items-center gap-1 xl:flex"
                    >
                        {visibleNavItems.map((item) => {
                            const active = isActivePath(url, item.href);

                            return (
                                <AppLink
                                    key={item.href}
                                    href={item.href}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'inline-flex min-h-11 items-center rounded-pill px-3.5 text-base font-medium transition-colors duration-150',
                                        active
                                            ? 'bg-brand-50 text-brand-700'
                                            : 'text-ink-muted hover:bg-surface-sunken hover:text-ink',
                                    )}
                                >
                                    {t(item.labelKey)}
                                </AppLink>
                            );
                        })}
                    </nav>

                    <div className="ml-auto flex items-center gap-1.5 sm:gap-2">
                        <LanguageSwitcher className="hidden sm:block" />

                        {user ? (
                            <>
                                <NotificationBell
                                    count={props.unreadNotifications}
                                />
                                <UserMenu user={user} />
                            </>
                        ) : (
                            <>
                                <ButtonLink
                                    href={authNav.login}
                                    variant="ghost"
                                    className="hidden whitespace-nowrap lg:inline-flex"
                                >
                                    {t('nav.login')}
                                </ButtonLink>
                                <ButtonLink
                                    href={authNav.register}
                                    variant="outline"
                                    className="hidden whitespace-nowrap lg:inline-flex"
                                >
                                    {t('nav.register')}
                                </ButtonLink>
                            </>
                        )}

                        <ButtonLink
                            href={dashboardNav.createProperty}
                            leadingIcon={
                                <PlusCircle
                                    aria-hidden="true"
                                    className="size-5"
                                />
                            }
                            className="hidden whitespace-nowrap sm:inline-flex"
                        >
                            {t('nav.postProperty')}
                        </ButtonLink>

                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={t('nav.openMenu')}
                            aria-expanded={drawerOpen}
                            aria-haspopup="dialog"
                            onClick={() => setDrawerOpen(true)}
                            className="xl:hidden"
                        >
                            <Menu aria-hidden="true" className="size-6" />
                        </Button>
                    </div>
                </div>
            </header>

            <Dialog
                open={drawerOpen}
                onClose={closeDrawer}
                title={t('nav.menu')}
                placement="left"
            >
                <nav aria-label={t('nav.main')} className="space-y-1">
                    {visibleNavItems.map((item) => (
                        <SidebarLink
                            key={item.href}
                            href={item.href}
                            active={isActivePath(url, item.href)}
                            onNavigate={closeDrawer}
                        >
                            {t(item.labelKey)}
                        </SidebarLink>
                    ))}
                </nav>

                <div className="mt-5 space-y-3 border-t border-line pt-5">
                    <ButtonLink
                        href={dashboardNav.createProperty}
                        fullWidth
                        leadingIcon={
                            <PlusCircle aria-hidden="true" className="size-5" />
                        }
                        onClick={closeDrawer}
                    >
                        {t('nav.postProperty')}
                    </ButtonLink>
                    {user ? (
                        <ButtonLink
                            href={dashboardNav.dashboard}
                            variant="outline"
                            fullWidth
                            onClick={closeDrawer}
                        >
                            {t('nav.user.dashboard')}
                        </ButtonLink>
                    ) : (
                        <div className="grid grid-cols-2 gap-3">
                            <ButtonLink
                                href={authNav.login}
                                variant="outline"
                                onClick={closeDrawer}
                            >
                                {t('nav.login')}
                            </ButtonLink>
                            <ButtonLink
                                href={authNav.register}
                                variant="secondary"
                                onClick={closeDrawer}
                            >
                                {t('nav.register')}
                            </ButtonLink>
                        </div>
                    )}
                    <LanguageSwitcher />
                </div>
            </Dialog>

            <main
                id={MAIN_CONTENT_ID}
                tabIndex={-1}
                className={cn('flex-1 focus:outline-none', mainClassName)}
            >
                {children}
            </main>

            {hideFooter ? null : (
                <footer className="bg-navy-900 text-slate-300">
                    <div className="mx-auto grid max-w-page gap-8 px-4 py-section sm:px-6 md:grid-cols-3 lg:px-8">
                        <div className="space-y-3">
                            <Logo tone="dark" />
                            <p className="max-w-xs text-base text-slate-300">
                                {tagline ?? t('footer.tagline')}
                            </p>
                            <p className="flex max-w-xs items-start gap-2 rounded-card bg-navy-800 p-3 text-sm text-slate-200">
                                <ShieldCheck
                                    aria-hidden="true"
                                    className="mt-1 size-5 shrink-0 text-brand-400"
                                />
                                {t('footer.safetyNote')}
                            </p>
                            <ContactDetails tone="dark" />
                            <SocialLinks tone="dark" />
                        </div>
                        <nav aria-label={t('footer.trustTitle')}>
                            <h2 className="text-base font-semibold text-white">
                                {t('footer.trustTitle')}
                            </h2>
                            <ul className="mt-2">
                                {footerTrust.map((item) => (
                                    <li key={item.href}>
                                        <AppLink
                                            href={item.href}
                                            className="inline-flex min-h-11 items-center text-base text-slate-300 underline-offset-4 hover:text-white hover:underline focus-visible:outline-white"
                                        >
                                            {t(item.labelKey)}
                                        </AppLink>
                                    </li>
                                ))}
                            </ul>
                        </nav>
                        <nav aria-label={t('footer.helpTitle')}>
                            <h2 className="text-base font-semibold text-white">
                                {t('footer.helpTitle')}
                            </h2>
                            <ul className="mt-2">
                                {footerHelp.map((item) => (
                                    <li key={item.href}>
                                        <AppLink
                                            href={item.href}
                                            className="inline-flex min-h-11 items-center text-base text-slate-300 underline-offset-4 hover:text-white hover:underline focus-visible:outline-white"
                                        >
                                            {t(item.labelKey)}
                                        </AppLink>
                                    </li>
                                ))}
                                {cmsFooterPages.map((item) => (
                                    <li key={item.slug}>
                                        <AppLink
                                            href={item.url}
                                            className="inline-flex min-h-11 items-center text-base text-slate-300 underline-offset-4 hover:text-white hover:underline focus-visible:outline-white"
                                        >
                                            {item.title}
                                        </AppLink>
                                    </li>
                                ))}
                            </ul>
                        </nav>
                    </div>
                    <div className="border-t border-white/10">
                        <div className="mx-auto flex max-w-page flex-wrap items-center justify-between gap-x-6 px-4 sm:px-6 lg:px-8">
                            <p className="py-4 text-sm text-slate-300">
                                {t('footer.copyright', {
                                    year: new Date().getFullYear(),
                                })}
                            </p>
                            <CookieSettingsLink />
                        </div>
                    </div>
                </footer>
            )}

            <FlashToasts />
            <ConsentBanner />
        </div>
    );
}
