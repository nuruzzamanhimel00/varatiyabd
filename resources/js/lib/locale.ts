import type { Locale } from '@/types/shared';

export const LOCALES: readonly Locale[] = ['bn', 'en'];
export const DEFAULT_LOCALE: Locale = 'bn';
export const EN_PREFIX = '/en';

/** `https://x`, `//x`, `mailto:`, `tel:`, `sms:`, `whatsapp:` and other schemes. */
export function isExternalHref(href: string): boolean {
    return /^(?:[a-z][a-z0-9+.-]*:|\/\/)/i.test(href);
}

/** True when the path is `/en` or starts with `/en/`, `/en?` or `/en#`. */
export function hasEnglishPrefix(path: string): boolean {
    return /^\/en(?:[/?#]|$)/.test(path);
}

/**
 * Prefix an internal path for the active locale.
 * bn (default) has no prefix, en gets `/en`. External URLs, hash-only /
 * relative links and already-prefixed paths are returned untouched.
 */
export function localizedHref(href: string, locale: Locale): string {
    if (
        locale !== 'en' ||
        isExternalHref(href) ||
        !href.startsWith('/') ||
        hasEnglishPrefix(href)
    ) {
        return href;
    }

    if (href === '/') {
        return EN_PREFIX;
    }

    // `/?q=1` and `/#top` keep the query/hash after the prefix.
    if (href.startsWith('/?') || href.startsWith('/#')) {
        return `${EN_PREFIX}${href.slice(1)}`;
    }

    return `${EN_PREFIX}${href}`;
}

/** Remove a leading `/en` so the path can be re-prefixed for another locale. */
export function stripLocalePrefix(path: string): string {
    if (!hasEnglishPrefix(path)) {
        return path;
    }

    const rest = path.slice(EN_PREFIX.length);

    if (rest === '') {
        return '/';
    }

    return rest.startsWith('/') ? rest : `/${rest}`;
}

/** The same page in another language (used by the language switcher). */
export function switchLocaleHref(currentUrl: string, target: Locale): string {
    return localizedHref(stripLocalePrefix(currentUrl), target);
}

/**
 * Laravel's paginator returns absolute URLs. Turn same-origin absolute URLs
 * into relative ones so Inertia can navigate client-side. Foreign origins
 * are returned unchanged.
 */
export function toRelativeUrl(href: string): string {
    if (!/^https?:\/\//i.test(href) || typeof window === 'undefined') {
        return href;
    }

    try {
        const url = new URL(href);

        return url.origin === window.location.origin
            ? `${url.pathname}${url.search}${url.hash}`
            : href;
    } catch {
        return href;
    }
}
