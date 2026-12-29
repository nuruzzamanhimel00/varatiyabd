import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { LanguageSwitcher } from '@/components/layout/LanguageSwitcher';
import { Logo } from '@/components/layout/Logo';
import { BannerArt } from '@/components/layout/PageBanner';
import { MAIN_CONTENT_ID, SkipLink } from '@/components/layout/SkipLink';
import { FlashToasts } from '@/components/ui/Toast';
import { useDocumentLang } from '@/hooks/useDocumentLang';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types/shared';

export type AuthLayoutProps = {
    children: ReactNode;
    /** Admin sign-in uses the navy surface so it never looks like the public login. */
    variant?: 'public' | 'admin';
};

/**
 * Centred single-card shell for sign in, registration, recovery and the
 * account status screen: logo, language switch, `<main>` with a max-w-md
 * column, and flash toasts. Pages with a banner (sign in, registration, recovery) show its
 * drawing: beside the card on wide screens, as a low strip above it on small ones. Use as a persistent layout:
 * `Page.layout = (page) => <AuthLayout>{page}</AuthLayout>`.
 */
export function AuthLayout({ children, variant = 'public' }: AuthLayoutProps) {
    useDocumentLang();

    const t = useT();
    const admin = variant === 'admin';
    const { banner } = usePage<PageProps>().props;
    const scene = !admin && banner?.visible ? banner : null;
    const width = scene ? 'max-w-md lg:max-w-5xl' : 'max-w-md';

    return (
        <div
            className={
                admin
                    ? 'flex min-h-dvh flex-col bg-navy-900'
                    : 'flex min-h-dvh flex-col bg-surface-muted'
            }
        >
            <SkipLink />

            <header
                className={cn(
                    'mx-auto flex w-full items-center justify-between gap-3 px-4 pt-4 sm:pt-6',
                    width,
                )}
            >
                <Logo tone={admin ? 'dark' : 'light'} />
                <LanguageSwitcher tone={admin ? 'dark' : 'light'} />
            </header>

            <main
                id={MAIN_CONTENT_ID}
                tabIndex={-1}
                className={cn(
                    'mx-auto w-full flex-1 px-4 py-6 focus:outline-none sm:py-10',
                    width,
                    scene &&
                        'lg:grid lg:grid-cols-[minmax(0,1fr)_28rem] lg:items-start lg:gap-10',
                )}
            >
                {scene ? (
                    <div className="mb-4 flex items-end gap-4 overflow-hidden rounded-sheet bg-brand-900 px-5 pt-4 text-white lg:sticky lg:top-10 lg:mb-0 lg:flex-col lg:items-stretch lg:px-10 lg:pt-10">
                        <div className="min-w-0 flex-1 self-center pb-4 lg:self-auto">
                            <p className="text-lg leading-snug font-bold lg:text-3xl">
                                {scene.title}
                            </p>
                            <p className="mt-2 hidden text-lg text-brand-100 lg:block">
                                {scene.subtitle}
                            </p>
                        </div>
                        <div className="relative h-24 w-32 shrink-0 overflow-hidden lg:h-72 lg:w-full">
                            <BannerArt />
                        </div>
                    </div>
                ) : null}
                <div className="min-w-0">{children}</div>
            </main>

            <footer
                className={
                    admin
                        ? 'px-4 pb-6 text-center text-sm text-slate-300'
                        : 'px-4 pb-6 text-center text-sm text-ink-muted'
                }
            >
                {t('footer.copyright', { year: new Date().getFullYear() })}
            </footer>

            <FlashToasts />
        </div>
    );
}
