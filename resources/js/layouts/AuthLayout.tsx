import type { ReactNode } from 'react';
import { LanguageSwitcher } from '@/components/layout/LanguageSwitcher';
import { Logo } from '@/components/layout/Logo';
import { MAIN_CONTENT_ID, SkipLink } from '@/components/layout/SkipLink';
import { FlashToasts } from '@/components/ui/Toast';
import { useDocumentLang } from '@/hooks/useDocumentLang';
import { useT } from '@/hooks/useT';

export type AuthLayoutProps = {
    children: ReactNode;
    /** Admin sign-in uses the navy surface so it never looks like the public login. */
    variant?: 'public' | 'admin';
};

/**
 * Centred single-card shell for sign in, registration, recovery and the
 * account status screen: logo, language switch, `<main>` with a max-w-md
 * column, and flash toasts. Use as a persistent layout:
 * `Page.layout = (page) => <AuthLayout>{page}</AuthLayout>`.
 */
export function AuthLayout({ children, variant = 'public' }: AuthLayoutProps) {
    useDocumentLang();

    const t = useT();
    const admin = variant === 'admin';

    return (
        <div
            className={
                admin
                    ? 'flex min-h-dvh flex-col bg-navy-900'
                    : 'flex min-h-dvh flex-col bg-surface-muted'
            }
        >
            <SkipLink />

            <header className="mx-auto flex w-full max-w-md items-center justify-between gap-3 px-4 pt-4 sm:pt-6">
                <Logo tone={admin ? 'dark' : 'light'} />
                <LanguageSwitcher tone={admin ? 'dark' : 'light'} />
            </header>

            <main
                id={MAIN_CONTENT_ID}
                tabIndex={-1}
                className="mx-auto w-full max-w-md flex-1 px-4 py-6 focus:outline-none sm:py-10"
            >
                {children}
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
