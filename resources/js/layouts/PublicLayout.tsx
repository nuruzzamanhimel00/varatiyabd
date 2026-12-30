import { usePage } from '@inertiajs/react';
import { ChevronDown, Menu, PlusCircle, ShieldCheck } from 'lucide-react';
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
import { TourGate } from '@/components/tour/TourGate';
import { TourRestartLink } from '@/components/tour/TourRestartLink';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { Dialog } from '@/components/ui/Dialog';
import { Dropdown } from '@/components/ui/Dropdown';
import { FlashToasts } from '@/components/ui/Toast';
import { useAuth } from '@/hooks/useAuth';
import { useDocumentLang } from '@/hooks/useDocumentLang';
import { useT } from '@/hooks/useT';
import { authNav, dashboardNav, isActivePath, publicNav } from '@/lib/nav';
import { cn } from '@/lib/utils';
import { show as categoryShow } from '@/routes/categories';
import { show as locationShow } from '@/routes/locations';

export type PublicLayoutProps = {
    children: ReactNode;
    /** Drop the footer (e.g. full-screen map search). */
    hideFooter?: boolean;
    /** Classes for `<main>` (default: none, pages control their own width). */
    mainClassName?: string;
};

type NavLink = { href: string; label: string };

/** A link, or a named group shown as a dropdown (desktop) or a titled list (drawer). */
type NavEntry =
    | (NavLink & { links?: undefined })
    | { label: string; prefix?: string; links: NavLink[] };

const moreLinks = [
    { href: publicNav.about, labelKey: 'nav.about' },
    { href: publicNav.contact, labelKey: 'nav.contact' },
    { href: publicNav.howItWorks, labelKey: 'nav.howItWorks' },
    { href: publicNav.safety, labelKey: 'nav.safety' },
    { href: publicNav.help, labelKey: 'nav.help' },
] as const;

const footerUseful = [
    { href: publicNav.howItWorks, labelKey: 'nav.howItWorks' },
    { href: publicNav.safety, labelKey: 'nav.safety' },
    { href: publicNav.help, labelKey: 'nav.help' },
    { href: publicNav.faq, labelKey: 'nav.faq' },
    { href: publicNav.terms, labelKey: 'nav.terms' },
    { href: publicNav.privacy, labelKey: 'nav.privacy' },
] as const;

const navItemClass =
    'inline-flex min-h-11 items-center gap-1 rounded-pill px-2 text-base font-medium whitespace-nowrap 2xl:px-3 transition-colors duration-150';
const navIdleClass = 'text-ink-muted hover:bg-surface-sunken hover:text-ink';
const navActiveClass = 'bg-brand-50 text-brand-700';

function FooterLinks({ title, links }: { title: string; links: NavLink[] }) {
    return (
        <nav aria-label={title}>
            <h2 className="text-base font-semibold text-white">{title}</h2>
            <ul className="mt-2">
                {links.map((link) => (
                    <li key={link.href}>
                        <AppLink
                            href={link.href}
                            className="inline-flex min-h-11 items-center text-base text-slate-300 underline-offset-4 hover:text-white hover:underline focus-visible:outline-white"
                        >
                            {link.label}
                        </AppLink>
                    </li>
                ))}
            </ul>
        </nav>
    );
}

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
    const categoryLinks = props.siteNav.categories.map((category) => ({
        href: categoryShow.url({ category: category.slug }),
        label: category.name,
    }));
    const areaLinks = props.siteNav.areas.map((area) => ({
        href: locationShow.url({ kind: area.kind, slug: area.slug }),
        label: area.name,
    }));
    const mapLinks = props.settings.map.enabled
        ? [{ href: publicNav.mapSearch, label: t('nav.mapSearch') }]
        : [];

    const entries: NavEntry[] = [
        { href: publicNav.home, label: t('nav.home') },
        { href: publicNav.properties, label: t('nav.propertySearch') },
        ...mapLinks,
        {
            label: t('nav.categories'),
            prefix: '/category',
            links: categoryLinks,
        },
        { label: t('nav.areas'), prefix: '/location', links: areaLinks },
        {
            label: t('nav.more'),
            links: moreLinks.map((link) => ({
                href: link.href,
                label: t(link.labelKey),
            })),
        },
    ];
    const navEntries = entries.filter(
        (entry) => entry.links === undefined || entry.links.length > 0,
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
                        data-tour="nav"
                        className="ml-2 hidden items-center xl:flex 2xl:ml-4 2xl:gap-1"
                    >
                        {navEntries.map((entry) => {
                            if (entry.links === undefined) {
                                const active = isActivePath(url, entry.href);

                                return (
                                    <AppLink
                                        key={entry.href}
                                        href={entry.href}
                                        aria-current={
                                            active ? 'page' : undefined
                                        }
                                        className={cn(
                                            navItemClass,
                                            active
                                                ? navActiveClass
                                                : navIdleClass,
                                        )}
                                    >
                                        {entry.label}
                                    </AppLink>
                                );
                            }

                            const active =
                                (entry.prefix !== undefined &&
                                    isActivePath(url, entry.prefix)) ||
                                entry.links.some((link) =>
                                    isActivePath(url, link.href),
                                );

                            return (
                                <Dropdown
                                    key={entry.label}
                                    label={entry.label}
                                    align="left"
                                    triggerClassName={cn(
                                        navItemClass,
                                        active ? navActiveClass : navIdleClass,
                                    )}
                                    trigger={
                                        <>
                                            {entry.label}
                                            <ChevronDown
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                        </>
                                    }
                                >
                                    <ul>
                                        {entry.links.map((link) => {
                                            const current = isActivePath(
                                                url,
                                                link.href,
                                            );

                                            return (
                                                <li key={link.href}>
                                                    <AppLink
                                                        href={link.href}
                                                        aria-current={
                                                            current
                                                                ? 'page'
                                                                : undefined
                                                        }
                                                        className={cn(
                                                            'flex min-h-11 items-center rounded-control px-3 text-base',
                                                            current
                                                                ? navActiveClass
                                                                : 'text-ink hover:bg-surface-sunken',
                                                        )}
                                                    >
                                                        {link.label}
                                                    </AppLink>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                </Dropdown>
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
                                    className="size-5 xl:hidden 2xl:block"
                                />
                            }
                            className="hidden whitespace-nowrap sm:inline-flex"
                        >
                            {t('nav.postProperty')}
                        </ButtonLink>

                        <Button
                            variant="ghost"
                            size="icon"
                            data-tour="nav"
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
                    {navEntries.map((entry) =>
                        entry.links === undefined ? (
                            <SidebarLink
                                key={entry.href}
                                href={entry.href}
                                active={isActivePath(url, entry.href)}
                                onNavigate={closeDrawer}
                            >
                                {entry.label}
                            </SidebarLink>
                        ) : (
                            <div key={entry.label} className="pt-3">
                                <h3 className="px-4 text-sm font-semibold text-ink-muted">
                                    {entry.label}
                                </h3>
                                <ul className="mt-1 grid grid-cols-2 gap-x-1">
                                    {entry.links.map((link) => (
                                        <li key={link.href}>
                                            <SidebarLink
                                                href={link.href}
                                                active={isActivePath(
                                                    url,
                                                    link.href,
                                                )}
                                                onNavigate={closeDrawer}
                                            >
                                                {link.label}
                                            </SidebarLink>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ),
                    )}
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
                    <TourRestartLink
                        onOpen={closeDrawer}
                        className="text-base font-medium text-brand-700"
                    />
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
                <footer className="bg-brand-900 text-slate-300">
                    <div className="mx-auto grid max-w-page gap-8 px-4 py-section sm:grid-cols-2 sm:px-6 lg:grid-cols-[2fr_1fr_1fr_1fr] lg:px-8">
                        <div className="space-y-3">
                            <Logo tone="dark" />
                            <p className="max-w-xs text-base text-slate-300">
                                {tagline ?? t('footer.tagline')}
                            </p>
                            <p className="flex max-w-xs items-start gap-2 rounded-card bg-white/10 p-3 text-sm text-slate-200">
                                <ShieldCheck
                                    aria-hidden="true"
                                    className="mt-1 size-5 shrink-0 text-brand-400"
                                />
                                {t('footer.safetyNote')}
                            </p>
                            <ContactDetails tone="dark" />
                            <SocialLinks tone="dark" />
                        </div>
                        <FooterLinks
                            title={t('footer.quickTitle')}
                            links={[
                                {
                                    href: publicNav.properties,
                                    label: t('nav.propertySearch'),
                                },
                                ...mapLinks,
                                {
                                    href: dashboardNav.createProperty,
                                    label: t('nav.postProperty'),
                                },
                                {
                                    href: publicNav.about,
                                    label: t('nav.about'),
                                },
                                {
                                    href: publicNav.contact,
                                    label: t('nav.contact'),
                                },
                            ]}
                        />
                        {categoryLinks.length > 0 ? (
                            <FooterLinks
                                title={t('footer.categoriesTitle')}
                                links={categoryLinks}
                            />
                        ) : null}
                        <FooterLinks
                            title={t('footer.helpTitle')}
                            links={[
                                ...footerUseful.map((link) => ({
                                    href: link.href,
                                    label: t(link.labelKey),
                                })),
                                ...cmsFooterPages.map((page) => ({
                                    href: page.url,
                                    label: page.title,
                                })),
                            ]}
                        />
                    </div>
                    <div className="border-t border-white/10">
                        <div className="mx-auto flex max-w-page flex-wrap items-center justify-between gap-x-6 px-4 sm:px-6 lg:px-8">
                            <p className="py-4 text-sm text-slate-300">
                                {t('footer.copyright', {
                                    year: new Date().getFullYear(),
                                })}
                            </p>
                            <TourRestartLink className="text-sm text-slate-300 hover:text-white focus-visible:outline-white" />
                            <CookieSettingsLink />
                        </div>
                    </div>
                </footer>
            )}

            <FlashToasts />
            <ConsentBanner />
            <TourGate />
        </div>
    );
}
