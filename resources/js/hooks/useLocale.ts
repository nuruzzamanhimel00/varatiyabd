import { usePage } from '@inertiajs/react';
import type { Locale } from '@/types/shared';

export type UseLocale = {
    locale: Locale;
    isBangla: boolean;
    isEnglish: boolean;
};

/** Active locale from the shared Inertia props (`bn` is the default). */
export function useLocale(): UseLocale {
    const { locale } = usePage().props;
    const active: Locale = locale === 'en' ? 'en' : 'bn';

    return {
        locale: active,
        isBangla: active === 'bn',
        isEnglish: active === 'en',
    };
}
