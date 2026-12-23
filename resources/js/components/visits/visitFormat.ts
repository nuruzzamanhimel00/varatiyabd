import type { Locale } from '@/types/shared';

const EARLIEST = 8 * 60;
const LATEST = 21 * 60;
const STEP = 30;

/** "14:30" -> "২:৩০ PM" / "2:30 pm" in the reader's language and digits. */
export function formatVisitTime(time: string, locale: Locale): string {
    const [hours, minutes] = time.split(':').map(Number);

    if (Number.isNaN(hours) || Number.isNaN(minutes)) {
        return time;
    }

    return new Intl.DateTimeFormat(locale === 'bn' ? 'bn-BD' : 'en-GB', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(1970, 0, 1, hours, minutes)));
}

/** "2026-12-30" -> "৩০ ডিসেম্বর, ২০২৬": a date without a clock, so no time-zone shift. */
export function formatVisitDate(date: string, locale: Locale): string {
    const [year, month, day] = date.split('-').map(Number);

    if (!year || !month || !day) {
        return date;
    }

    return new Intl.DateTimeFormat(locale === 'bn' ? 'bn-BD' : 'en-GB', {
        dateStyle: 'medium',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(year, month - 1, day)));
}

/** Half-hour slots between the earliest and latest time ("08:00" ... "21:00"). */
export function visitTimeSlots(earliest = '08:00', latest = '21:00'): string[] {
    const toMinutes = (value: string) => {
        const [hours, minutes] = value.split(':').map(Number);

        return hours * 60 + minutes;
    };
    const from = Number.isNaN(toMinutes(earliest))
        ? EARLIEST
        : toMinutes(earliest);
    const to = Number.isNaN(toMinutes(latest)) ? LATEST : toMinutes(latest);
    const slots: string[] = [];

    for (let at = from; at <= to; at += STEP) {
        slots.push(
            `${String(Math.floor(at / 60)).padStart(2, '0')}:${String(at % 60).padStart(2, '0')}`,
        );
    }

    return slots;
}

/** Today in Bangladesh as `YYYY-MM-DD` (the server counts the booking window in this zone). */
export function dhakaDate(offsetDays = 0, now: Date = new Date()): string {
    const shifted = new Date(now.getTime() + offsetDays * 86_400_000);

    return new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Dhaka',
    }).format(shifted);
}
