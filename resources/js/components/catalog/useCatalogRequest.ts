import { router } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { useLocale } from '@/hooks/useLocale';
import { localizedHref } from '@/lib/locale';
import type { Locale } from '@/types/shared';

type RequestMethod = 'get' | 'post' | 'put' | 'patch' | 'delete';

/** Anything a Wayfinder route helper returns: `{ url, method }`. */
type RouteTarget = { url: string; method: RequestMethod };

/**
 * Wayfinder helpers return root (Bangla) URLs because routes are registered
 * twice; add the `/en` prefix for English before handing them to Inertia.
 */
export function localizedRoute<T extends RouteTarget>(
    route: T,
    locale: Locale,
): { url: string; method: T['method'] } {
    return { url: localizedHref(route.url, locale), method: route.method };
}

/**
 * Fire one admin request (toggle, move, delete) with a shared pending flag.
 * Page state comes back from the server redirect; flashes show as toasts.
 */
export function useCatalogRequest() {
    const { locale } = useLocale();
    const [pending, setPending] = useState(false);

    const send = useCallback(
        (
            route: RouteTarget,
            data?: Record<string, string | number | boolean | null>,
            onDone?: () => void,
        ) => {
            const target = localizedRoute(route, locale);

            router.visit(target.url, {
                method: target.method,
                data,
                preserveScroll: true,
                onStart: () => setPending(true),
                onFinish: () => {
                    setPending(false);
                    onDone?.();
                },
            });
        },
        [locale],
    );

    return { send, pending };
}

/** True while an Inertia visit (pagination, drill-down) is loading. */
export function useNavigating(): boolean {
    const [navigating, setNavigating] = useState(false);

    useEffect(() => {
        const removeStart = router.on('start', () => setNavigating(true));
        const removeFinish = router.on('finish', () => setNavigating(false));

        return () => {
            removeStart();
            removeFinish();
        };
    }, []);

    return navigating;
}
