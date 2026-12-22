import { usePage } from '@inertiajs/react';
import { Languages } from 'lucide-react';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { switchLocaleHref } from '@/lib/locale';
import { cn } from '@/lib/utils';
import type { Locale } from '@/types/shared';

export type LanguageSwitcherProps = {
    /** `dark` for navy backgrounds. */
    tone?: 'light' | 'dark';
    className?: string;
};

const options: { locale: Locale; label: string; name: string }[] = [
    { locale: 'bn', label: 'বাংলা', name: 'Bangla' },
    { locale: 'en', label: 'English', name: 'English' },
];

/**
 * বাংলা / English switch. Uses plain `<a>` links on purpose: switching the
 * language is a full page load so the server renders `<html lang>`, fonts and
 * translated server-side content correctly. The target keeps the current path
 * (`/en` is added or removed). `hreflang`/`lang` mark each option's language.
 * States: default / hover / focus-visible / current (`aria-current`, filled).
 */
export function LanguageSwitcher({
    tone = 'light',
    className,
}: LanguageSwitcherProps) {
    const t = useT();
    const { locale } = useLocale();
    const { url } = usePage();
    const dark = tone === 'dark';

    return (
        <nav aria-label={t('lang.switch')} className={className}>
            <ul
                className={cn(
                    'inline-flex items-center rounded-pill border p-0.5',
                    dark ? 'border-white/30' : 'border-line-strong bg-surface',
                )}
            >
                <li aria-hidden="true" className="pr-1 pl-2.5">
                    <Languages
                        className={cn(
                            'size-4',
                            dark ? 'text-slate-300' : 'text-ink-subtle',
                        )}
                    />
                </li>
                {options.map((option) => {
                    const current = option.locale === locale;

                    return (
                        <li key={option.locale}>
                            <a
                                href={switchLocaleHref(url, option.locale)}
                                lang={option.locale}
                                hrefLang={option.locale}
                                aria-current={current ? 'true' : undefined}
                                className={cn(
                                    'inline-flex min-h-11 min-w-11 items-center justify-center rounded-pill px-3 text-sm font-medium transition-colors duration-150',
                                    dark && 'focus-visible:outline-white',
                                    current
                                        ? 'bg-brand-600 text-white'
                                        : dark
                                          ? 'text-slate-200 hover:bg-white/10'
                                          : 'text-ink-muted hover:bg-surface-sunken',
                                )}
                            >
                                {option.label}
                            </a>
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}
