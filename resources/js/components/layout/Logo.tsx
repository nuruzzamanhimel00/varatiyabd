import { House } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { homeHref } from '@/lib/nav';
import { cn } from '@/lib/utils';

export type LogoProps = {
    /** `dark` for navy backgrounds (white wordmark). */
    tone?: 'light' | 'dark';
    className?: string;
    /** Keep the link localised (default) or point at a fixed path. */
    href?: string;
    localize?: boolean;
};

/** Wordmark: green house tile + "VaratiyaBD". `translate="no"` keeps the brand untouched by auto-translate. */
export function Logo({
    tone = 'light',
    className,
    href = homeHref,
    localize = true,
}: LogoProps) {
    return (
        <AppLink
            href={href}
            localize={localize}
            aria-label="VaratiyaBD"
            className={cn(
                'inline-flex min-h-11 items-center gap-2 rounded-control',
                tone === 'dark' && 'focus-visible:outline-white',
                className,
            )}
        >
            <span
                aria-hidden="true"
                className="flex size-9 items-center justify-center rounded-control bg-brand-600 text-white"
            >
                <House className="size-5" strokeWidth={2.25} />
            </span>
            <span
                translate="no"
                className={cn(
                    'text-xl font-bold',
                    tone === 'dark' ? 'text-white' : 'text-ink',
                )}
            >
                Varatiya
                <span
                    className={
                        tone === 'dark' ? 'text-brand-400' : 'text-brand-600'
                    }
                >
                    BD
                </span>
            </span>
        </AppLink>
    );
}
