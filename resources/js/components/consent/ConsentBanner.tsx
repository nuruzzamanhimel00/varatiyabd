import { usePage } from '@inertiajs/react';
import { Cookie, X } from 'lucide-react';
import { useEffect, useRef } from 'react';
import type { KeyboardEvent } from 'react';
import { AppLink } from '@/components/AppLink';
import { Button } from '@/components/ui/Button';
import { useConsent } from '@/hooks/useConsent';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { privacy } from '@/routes/pages';
import type { PublicSettings } from '@/types/shared';

function filled(value: string | null | undefined): string | null {
    return value && value.trim() !== '' ? value.trim() : null;
}

/**
 * Cookie consent notice (SRS 22.6). Mount once in the public layout.
 *
 * A non-modal region pinned to the bottom edge: it takes no focus and traps
 * nothing while it appears on its own, and the page stays usable behind it.
 * "Accept all" and "Only necessary" are the same button style and size (no
 * dark patterns). It only shows while consent is required and ads are active,
 * and again when the visitor reopens it from the footer, where it takes focus,
 * can be closed with the button or Escape, and hands focus back afterwards.
 * It has no animation, so `prefers-reduced-motion` needs no special handling.
 */
export function ConsentBanner() {
    const t = useT();
    const { locale } = useLocale();
    const { settings } = usePage().props as { settings?: PublicSettings };
    const {
        bannerVisible,
        reopened,
        choice,
        acceptAll,
        acceptNecessary,
        closeBanner,
    } = useConsent();
    const regionRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (bannerVisible && reopened) {
            regionRef.current?.focus();
        }
    }, [bannerVisible, reopened]);

    if (!bannerVisible) {
        return null;
    }

    const custom = filled(settings?.privacy?.[`banner_text_${locale}`]);
    const policyUrl = filled(settings?.privacy?.policy_url) ?? privacy.url();

    const onKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
        if (event.key === 'Escape' && reopened) {
            closeBanner();
        }
    };

    return (
        <div
            ref={regionRef}
            role="region"
            aria-labelledby="consent-title"
            tabIndex={-1}
            onKeyDown={onKeyDown}
            className="pb-safe fixed inset-x-0 bottom-0 z-50 p-3 focus:outline-none sm:p-4"
        >
            <div className="mx-auto max-h-[85dvh] max-w-3xl overflow-y-auto rounded-card border border-line-strong bg-surface p-4 shadow-raised sm:p-5">
                <div className="flex items-start gap-3">
                    <Cookie
                        aria-hidden="true"
                        className="mt-1 size-5 shrink-0 text-brand-700"
                    />
                    <div className="min-w-0 flex-1">
                        <h2
                            id="consent-title"
                            className="text-base font-semibold text-ink"
                        >
                            {t('consent.title')}
                        </h2>
                        <p className="mt-1 text-sm leading-6 text-ink-muted">
                            {custom ?? t('consent.text')}
                        </p>
                        <AppLink
                            href={policyUrl}
                            className="inline-flex min-h-11 items-center text-sm font-medium text-brand-700 underline underline-offset-4 hover:text-brand-800"
                        >
                            {t('consent.policy')}
                        </AppLink>
                        {reopened && choice !== null ? (
                            <p className="text-sm leading-6 text-ink-subtle">
                                {t(`consent.current.${choice}`)}
                            </p>
                        ) : null}
                    </div>
                    {reopened ? (
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={t('consent.close')}
                            onClick={closeBanner}
                            className="-mt-1 -mr-1 shrink-0"
                        >
                            <X aria-hidden="true" className="size-5" />
                        </Button>
                    ) : null}
                </div>

                <div className="mt-3 grid grid-cols-2 gap-3 sm:flex sm:justify-end">
                    <Button variant="outline" onClick={acceptNecessary}>
                        {t('consent.necessaryOnly')}
                    </Button>
                    <Button variant="outline" onClick={acceptAll}>
                        {t('consent.acceptAll')}
                    </Button>
                </div>
            </div>
        </div>
    );
}
