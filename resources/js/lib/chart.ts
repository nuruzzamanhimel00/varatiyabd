import type { Locale } from '@/types/shared';

/** Round a maximum up to 1, 2, 5 or 10 times a power of ten, for tidy axes. */
export function niceMax(value: number): number {
    if (value <= 0) {
        return 1;
    }

    const exponent = Math.floor(Math.log10(value));
    const base = 10 ** exponent;
    const fraction = value / base;
    const step = [1, 2, 5, 10].find((candidate) => fraction <= candidate) ?? 10;

    return step * base;
}

/** `YYYY-MM-DD` (a plain calendar day, no time zone) to "21 Dec" / "২১ ডিসে". */
export function formatDay(
    date: string,
    locale: Locale,
    withYear = false,
): string {
    const parsed = new Date(`${date}T00:00:00Z`);

    if (Number.isNaN(parsed.getTime())) {
        return date;
    }

    return new Intl.DateTimeFormat(locale === 'bn' ? 'bn-BD' : 'en-GB', {
        day: 'numeric',
        month: 'short',
        ...(withYear ? { year: 'numeric' } : {}),
        timeZone: 'UTC',
    }).format(parsed);
}
