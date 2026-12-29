import { Bell } from 'lucide-react';
import { useEffect, useState } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { dashboardNav } from '@/lib/nav';
import { cn } from '@/lib/utils';

export type NotificationBellProps = {
    /** Unread notifications (usually `usePage().props.unreadNotifications`). */
    count: number;
    href?: string;
    localize?: boolean;
    tone?: 'light' | 'dark';
    className?: string;
};

/** Highest count the bell has rung for, so it rings for new ones and not on every page. */
let rungFor = 0;

/**
 * Bell link with an unread badge (capped at 99+). The accessible name carries
 * the count ("Notifications, 3 unread"); the visual badge is aria-hidden.
 * States: default / hover / focus-visible / unread (red count badge).
 */
export function NotificationBell({
    count,
    href = dashboardNav.notifications,
    localize = true,
    tone = 'light',
    className,
}: NotificationBellProps) {
    const t = useT();
    const { locale } = useLocale();
    const hasUnread = count > 0;
    const [ringing, setRinging] = useState(0);

    useEffect(() => {
        if (count > rungFor) {
            setRinging(count);
        }

        rungFor = count;
    }, [count]);

    const shown = count > 99 ? '99+' : localizeDigits(count, locale);

    return (
        <AppLink
            href={href}
            localize={localize}
            aria-label={
                hasUnread
                    ? t('notifications.withCount', { count })
                    : t('notifications.label')
            }
            className={cn(
                'relative inline-flex size-11 items-center justify-center rounded-full transition-colors duration-150',
                tone === 'dark'
                    ? 'text-slate-200 hover:bg-white/10 focus-visible:outline-white'
                    : 'text-ink-muted hover:bg-surface-sunken hover:text-ink',
                className,
            )}
        >
            <Bell
                key={ringing}
                aria-hidden="true"
                className={cn(
                    'size-6 origin-top',
                    ringing > 0 && 'animate-ring',
                )}
            />
            {hasUnread ? (
                <span
                    aria-hidden="true"
                    className="absolute top-0.5 right-0.5 inline-flex min-w-5 items-center justify-center rounded-full bg-danger-solid px-1 text-xs leading-5 font-semibold text-white tabular-nums"
                >
                    {shown}
                </span>
            ) : null}
        </AppLink>
    );
}
