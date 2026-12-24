import type { Locale } from '@/types/shared';

const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'] as const;
const NBSP = '\u00a0';

/** Latin digits to Bangla digits (০১২৩৪৫৬৭৮৯). */
export function toBanglaDigits(value: string | number): string {
    return String(value).replace(/[0-9]/g, (digit) => BN_DIGITS[Number(digit)]);
}

/** Bangla digits to Latin digits; use before sending search input to the backend. */
export function toLatinDigits(value: string): string {
    return value.replace(/[০-৯]/g, (digit) =>
        String(BN_DIGITS.indexOf(digit as (typeof BN_DIGITS)[number])),
    );
}

/** Digits follow the locale: bn gives ০-৯, en gives ASCII. */
export function localizeDigits(value: string | number, locale: Locale): string {
    return locale === 'bn' ? toBanglaDigits(value) : String(value);
}

/**
 * South-Asian grouping (lakh/crore): 2800000 -> 28,00,000.
 * Done by hand so server and browser always render the same string.
 */
function groupIndian(digits: string): string {
    if (digits.length <= 3) {
        return digits;
    }

    const lastThree = digits.slice(-3);
    const rest = digits.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');

    return `${rest},${lastThree}`;
}

/** Integer with lakh/crore grouping in the locale's digits. */
export function formatNumber(value: number, locale: Locale = 'bn'): string {
    if (!Number.isFinite(value)) {
        return '';
    }

    const rounded = Math.round(Math.abs(value));
    const grouped = groupIndian(String(rounded));
    const sign = value < 0 && rounded !== 0 ? '-' : '';

    return localizeDigits(`${sign}${grouped}`, locale);
}

/** Decimal with fixed fraction digits, e.g. distance 1.2 -> ১.২. */
export function formatDecimal(
    value: number,
    locale: Locale = 'bn',
    fractionDigits = 1,
): string {
    if (!Number.isFinite(value)) {
        return '';
    }

    const [integer, fraction] = Math.abs(value)
        .toFixed(fractionDigits)
        .split('.');
    const sign = value < 0 ? '-' : '';
    const body = fraction
        ? `${groupIndian(integer)}.${fraction}`
        : groupIndian(integer);

    return localizeDigits(`${sign}${body}`, locale);
}

/**
 * Money is stored as integer taka. Not `Intl` currency style: bn-BD puts the
 * symbol after the number and en-BD has no lakh grouping.
 * formatTaka(28000)         -> "৳ ২৮,০০০"
 * formatTaka(2800000, 'en') -> "৳ 28,00,000"
 */
export function formatTaka(amount: number, locale: Locale = 'bn'): string {
    return `৳${NBSP}${formatNumber(amount, locale)}`;
}

/**
 * Rent short enough for a map marker: 15000 -> "৳১৫ হাজার" / "৳15K",
 * 150000 -> "৳১.৫ লাখ" / "৳1.5 lakh".
 */
export function formatRentShort(amount: number, locale: Locale = 'bn'): string {
    const short = (value: number): number => Math.round(value * 10) / 10;
    const [value, unit] =
        amount < 1_000
            ? [amount, '']
            : short(amount / 1_000) < 100
              ? [short(amount / 1_000), locale === 'bn' ? ' হাজার' : 'K']
              : short(amount / 100_000) < 100
                ? [short(amount / 100_000), locale === 'bn' ? ' লাখ' : ' lakh']
                : [
                      short(amount / 10_000_000),
                      locale === 'bn' ? ' কোটি' : ' crore',
                  ];

    return `৳${localizeDigits(value, locale)}${unit}`.replace(' ', NBSP);
}

/** 1.2 -> "১.২" (the unit lives in the translation layer). */
export function formatDistance(km: number, locale: Locale = 'bn'): string {
    return formatDecimal(km, locale, km < 10 ? 1 : 0);
}

function intlLocale(locale: Locale): string {
    return locale === 'bn' ? 'bn-BD' : 'en-GB';
}

/** ISO string from Laravel -> medium date, e.g. "৩০ জানু, ২০২৬". */
export function formatDate(iso: string, locale: Locale = 'bn'): string {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return new Intl.DateTimeFormat(intlLocale(locale), {
        dateStyle: 'medium',
        timeZone: 'Asia/Dhaka',
    }).format(date);
}

const RELATIVE_UNITS: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 31_536_000],
    ['month', 2_592_000],
    ['day', 86_400],
    ['hour', 3_600],
    ['minute', 60],
];

/** ISO string -> "২ ঘন্টা আগে" / "2 hours ago". */
export function formatRelativeTime(
    iso: string,
    locale: Locale = 'bn',
    now: Date = new Date(),
): string {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const diffSeconds = Math.round((date.getTime() - now.getTime()) / 1000);
    const formatter = new Intl.RelativeTimeFormat(intlLocale(locale), {
        numeric: 'auto',
    });

    for (const [unit, seconds] of RELATIVE_UNITS) {
        if (Math.abs(diffSeconds) >= seconds) {
            return formatter.format(Math.round(diffSeconds / seconds), unit);
        }
    }

    return formatter.format(Math.round(diffSeconds / 60), 'minute');
}
