import { formatDecimal, formatNumber } from '@/lib/format';
import type { Locale } from '@/types/shared';

/** 2048 -> "2 KB", 3145728 -> "3 MB" (digits follow the locale). */
export function formatFileSize(bytes: number, locale: Locale): string {
    if (bytes >= 1024 * 1024) {
        return `${formatDecimal(bytes / (1024 * 1024), locale, 1)} MB`;
    }

    return `${formatNumber(Math.max(1, Math.round(bytes / 1024)), locale)} KB`;
}

export const ACCEPTED_TYPES =
    '.jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf';

const ACCEPTED_MIME = new Set(['image/jpeg', 'image/png', 'application/pdf']);

/** Client-side pre-check only; the server reads the file content. */
export function isAcceptedFile(file: File): boolean {
    return ACCEPTED_MIME.has(file.type);
}
