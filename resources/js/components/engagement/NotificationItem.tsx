import { router, useHttp } from '@inertiajs/react';
import { Bell, ChevronRight } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { Button } from '@/components/ui/Button';
import { hasKey } from '@/i18n';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { read } from '@/routes/notifications';
import type { NotificationRow } from '@/types/engagement';
import { useLocalizedUrl } from './useLocalizedUrl';

export type NotificationItemProps = {
    notification: NotificationRow;
};

/** Only strings and numbers are usable as translation params. */
function textParams(
    params: NotificationRow['params'],
): Record<string, string | number> {
    const result: Record<string, string | number> = {};

    for (const [name, value] of Object.entries(params)) {
        if (typeof value === 'string' || typeof value === 'number') {
            result[name] = value;
        }
    }

    return result;
}

/**
 * One notification, rendered from its `title_key` / `body_key` + `params`
 * through the i18n dictionaries, so it follows the language the user reads
 * now. An unknown key falls back to a generic line. Unread items are marked
 * with a dot, a bold title and visually hidden "Unread" text.
 */
export function NotificationItem({ notification }: NotificationItemProps) {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const quietRead = useHttp({});
    const unread = notification.read_at === null;
    const params = textParams(notification.params);

    const title =
        notification.title_key && hasKey(notification.title_key)
            ? t(notification.title_key, params)
            : t('notifications.generic.title');
    const body =
        notification.body_key && hasKey(notification.body_key)
            ? t(notification.body_key, params)
            : t('notifications.generic.body');

    const markRead = () => {
        router.post(
            localize(read(notification.id).url),
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    /** Mark as read without a page visit, so following the link is not cancelled. */
    const markReadQuietly = () => {
        if (unread) {
            quietRead
                .post(localize(read(notification.id).url))
                .catch(() => undefined);
        }
    };

    return (
        <li
            className={cn(
                'flex gap-3 rounded-card border p-4 sm:gap-4',
                unread
                    ? 'border-brand-200 bg-brand-50'
                    : 'border-line bg-surface',
            )}
        >
            <span
                aria-hidden="true"
                className={cn(
                    'mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-full',
                    unread
                        ? 'bg-brand-600 text-white'
                        : 'bg-surface-sunken text-ink-muted',
                )}
            >
                <Bell className="size-5" />
            </span>
            <div className="min-w-0 flex-1">
                <p
                    className={cn(
                        'text-base text-ink',
                        unread ? 'font-semibold' : 'font-medium',
                    )}
                >
                    {unread ? (
                        <span className="sr-only">
                            {t('engagement.notificationCentre.unread')}:{' '}
                        </span>
                    ) : null}
                    {title}
                </p>
                <p className="mt-0.5 text-base text-ink-muted">{body}</p>
                <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                    {notification.created_at ? (
                        <time
                            dateTime={notification.created_at}
                            className="text-sm text-ink-subtle"
                        >
                            {formatRelativeTime(
                                notification.created_at,
                                locale,
                            )}
                        </time>
                    ) : null}
                    {notification.url ? (
                        <AppLink
                            href={notification.url}
                            onClick={markReadQuietly}
                            className="inline-flex min-h-11 items-center gap-1 text-base font-medium text-brand-700 underline-offset-4 hover:underline"
                        >
                            {t('engagement.notificationCentre.open')}
                            <ChevronRight
                                aria-hidden="true"
                                className="size-4"
                            />
                        </AppLink>
                    ) : null}
                    {unread ? (
                        <Button size="sm" variant="ghost" onClick={markRead}>
                            {t('engagement.notificationCentre.markRead')}
                        </Button>
                    ) : null}
                </div>
            </div>
            {unread ? (
                <span
                    aria-hidden="true"
                    className="mt-2 size-2.5 shrink-0 rounded-full bg-danger-solid"
                />
            ) : null}
        </li>
    );
}
