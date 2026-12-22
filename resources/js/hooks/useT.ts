import { useCallback } from 'react';
import { localizeDigits } from '@/lib/format';
import { translate } from '@/i18n';
import type { TranslationParams } from '@/i18n';
import { useLocale } from '@/hooks/useLocale';

export type TranslateFn = (key: string, params?: TranslationParams) => string;

/**
 * `const t = useT(); t('common.save'); t('property.bedsShort', { count: 2 })`
 * Falls back bn -> en -> key. Numeric params use the locale's digits.
 */
export function useT(): TranslateFn {
    const { locale } = useLocale();

    return useCallback(
        (key, params) =>
            translate(locale, key, params, (value) =>
                localizeDigits(value, locale),
            ),
        [locale],
    );
}
