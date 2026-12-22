import { useCallback } from 'react';
import { useLocale } from '@/hooks/useLocale';
import { localizedHref } from '@/lib/locale';

/**
 * Wayfinder gives root-relative URLs (`route(...).url`). Wrap them with this
 * before a `router`/`useHttp` call so English users stay under `/en`.
 */
export function useLocalizedUrl(): (url: string) => string {
    const { locale } = useLocale();

    return useCallback((url) => localizedHref(url, locale), [locale]);
}
