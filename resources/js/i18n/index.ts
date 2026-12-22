import type { Locale } from '@/types/shared';
import bn from './bn.json';
import en from './en.json';

export type TranslationParams = Record<string, string | number>;
type Dictionary = Record<string, string>;

/**
 * Per-feature dictionaries can live next to the base files without touching
 * them: `i18n/modules/<namespace>.bn.json` and `<namespace>.en.json`
 * (flat dotted keys). They are bundled statically via an eager glob.
 */
const moduleFiles = import.meta.glob<Dictionary>('./modules/*.json', {
    eager: true,
    import: 'default',
});

function collectModules(suffix: Locale): Dictionary {
    const merged: Dictionary = {};

    for (const [path, dictionary] of Object.entries(moduleFiles)) {
        if (path.endsWith(`.${suffix}.json`)) {
            Object.assign(merged, dictionary);
        }
    }

    return merged;
}

export const dictionaries: Record<Locale, Dictionary> = {
    bn: { ...bn, ...collectModules('bn') },
    en: { ...en, ...collectModules('en') },
};

const FALLBACK_ORDER: Record<Locale, Locale[]> = {
    bn: ['bn', 'en'],
    en: ['en', 'bn'],
};

const pluralRules: Partial<Record<Locale, Intl.PluralRules>> = {};

/**
 * Plural suffix for a count (`one` / `other`, or whatever the locale's
 * `Intl.PluralRules` returns, e.g. `zero`/`few` are ignored by falling back to
 * the plain key). Bangla has no singular/plural distinction in these strings,
 * so a missing `_one` simply falls back to the plain key.
 */
function pluralCategory(locale: Locale, count: number): string {
    pluralRules[locale] ??= new Intl.PluralRules(locale);

    return pluralRules[locale].select(count);
}

const warned = new Set<string>();

function warnMissing(locale: Locale, key: string): void {
    if (!import.meta.env.DEV) {
        return;
    }

    const id = `${locale}:${key}`;

    if (warned.has(id)) {
        return;
    }

    warned.add(id);
    console.warn(`[i18n] Missing "${locale}" translation for "${key}".`);
}

/** True when any dictionary can answer this key. */
export function hasKey(key: string): boolean {
    return key in dictionaries.bn || key in dictionaries.en;
}

/**
 * Look a key up for the locale, falling back bn -> en -> key (the key itself
 * is returned last so a missing string is visible, never blank).
 * `:param` placeholders are replaced; numeric params get locale digits.
 * Pass a numeric `count` param to select a plural form: `key_one` /
 * `key_other` (per `Intl.PluralRules`) is preferred, the plain `key` is the
 * fallback and doubles as the "other" form. When `count` is a pre-formatted
 * string, pass the raw number as `plural` instead.
 */
export function translate(
    locale: Locale,
    key: string,
    params?: TranslationParams,
    formatParam?: (value: number) => string,
): string {
    let text: string | undefined;

    const count = params?.plural ?? params?.count;
    const pluralKey =
        typeof count === 'number'
            ? `${key}_${pluralCategory(locale, count)}`
            : undefined;

    for (const candidate of FALLBACK_ORDER[locale]) {
        text =
            (pluralKey ? dictionaries[candidate][pluralKey] : undefined) ??
            dictionaries[candidate][key];

        if (text !== undefined) {
            if (candidate !== locale) {
                warnMissing(locale, key);
            }

            break;
        }
    }

    if (text === undefined) {
        warnMissing(locale, key);

        return key;
    }

    if (!params) {
        return text;
    }

    return text.replace(/:([A-Za-z_][A-Za-z0-9_]*)/g, (match, name: string) => {
        const value = params[name];

        if (value === undefined) {
            return match;
        }

        return typeof value === 'number' && formatParam
            ? formatParam(value)
            : String(value);
    });
}
