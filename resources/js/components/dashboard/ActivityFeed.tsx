import { ScrollText } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { EmptyState } from '@/components/ui';
import { hasKey } from '@/i18n';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate, formatRelativeTime } from '@/lib/format';
import { show as showProperty } from '@/routes/admin/properties';
import { show as showReport } from '@/routes/admin/reports';
import { show as showUser } from '@/routes/admin/users';
import type { ActivityEntry } from '@/types/dashboard';

/** Admin page for an audit subject, or null when there is none to open. */
function subjectHref(entry: ActivityEntry): string | null {
    if (entry.subject_id === null) {
        return null;
    }

    switch (entry.subject_type) {
        case 'user':
            return showUser.url(entry.subject_id);
        case 'property':
            return showProperty.url(entry.subject_id);
        case 'property_report':
            return showReport.url(entry.subject_id);
        default:
            return null;
    }
}

export type ActivityFeedProps = {
    entries: ActivityEntry[];
};

/**
 * Latest audit entries: "Actor did something". The label comes from
 * `activity.<action>`; an unknown action falls back to the raw dotted name.
 * All values are rendered as text (React escapes them).
 */
export function ActivityFeed({ entries }: ActivityFeedProps) {
    const t = useT();
    const { locale } = useLocale();

    if (entries.length === 0) {
        return (
            <EmptyState
                icon={<ScrollText />}
                title={t('admin.dashboard.activity.empty')}
                headingAs="h3"
                className="py-8"
            />
        );
    }

    return (
        <ol className="divide-y divide-line">
            {entries.map((entry) => {
                const key = `activity.${entry.action}`;
                const label = hasKey(key) ? t(key) : entry.action;
                const href = subjectHref(entry);

                return (
                    <li
                        key={entry.id}
                        className="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
                    >
                        <p className="min-w-0 text-base break-words text-ink">
                            <span className="font-semibold">
                                {entry.actor_name ??
                                    t('admin.dashboard.activity.system')}
                            </span>{' '}
                            {label}
                        </p>
                        <div className="flex shrink-0 items-center gap-4 text-sm text-ink-muted">
                            {entry.created_at ? (
                                <time
                                    dateTime={entry.created_at}
                                    title={formatDate(entry.created_at, locale)}
                                >
                                    {formatRelativeTime(
                                        entry.created_at,
                                        locale,
                                    )}
                                </time>
                            ) : null}
                            {href ? (
                                <AppLink
                                    href={href}
                                    className="inline-flex min-h-11 min-w-11 items-center justify-center font-semibold text-brand-700 underline-offset-4 hover:underline"
                                >
                                    {t('admin.dashboard.activity.view')}
                                </AppLink>
                            ) : null}
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}
