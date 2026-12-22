import { useEffect } from 'react';
import { useLocale } from '@/hooks/useLocale';

/**
 * Keep `<html lang>` in step with the shared locale after client-side visits
 * (the server renders it on the first load). Screen readers and font fallback
 * depend on it. Layouts call this once.
 */
export function useDocumentLang(): void {
    const { locale } = useLocale();

    useEffect(() => {
        document.documentElement.lang = locale;
    }, [locale]);
}
