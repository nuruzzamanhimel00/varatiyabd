import { useLocale } from '@/hooks/useLocale';
import { localizedHref } from '@/lib/locale';

/**
 * Wayfinder route helpers return root-relative URLs; add the `/en` prefix in
 * English so form posts and links stay in the visitor's language.
 */
export function useLocalizedUrl(): (url: string) => string {
    const { locale } = useLocale();

    return (url) => localizedHref(url, locale);
}
