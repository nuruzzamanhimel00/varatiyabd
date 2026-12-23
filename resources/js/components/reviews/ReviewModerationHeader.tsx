import { Star } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { Alert } from '@/components/ui/Alert';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index } from '@/routes/admin/reviews';
import { index as reportsIndex } from '@/routes/admin/reviews/reports';

export type ReviewModerationHeaderProps = {
    current: 'reviews' | 'reports';
    moduleEnabled: boolean;
    openReports: number;
};

/**
 * Title, the "module is off" banner and the Reviews / Reports switch shared
 * by both admin review pages.
 */
export function ReviewModerationHeader({
    current,
    moduleEnabled,
    openReports,
}: ReviewModerationHeaderProps) {
    const t = useT();
    const { locale } = useLocale();

    const tabs = [
        {
            id: 'reviews',
            href: index.url(),
            label: t('reviews.admin.tabs.reviews'),
        },
        {
            id: 'reports',
            href: reportsIndex.url(),
            label: t('reviews.admin.tabs.reports'),
            count: openReports,
        },
    ] as const;

    return (
        <>
            <h1 className="flex items-center gap-2 text-2xl font-semibold text-ink sm:text-3xl">
                <Star aria-hidden="true" className="size-7 text-accent-500" />
                {t('reviews.admin.title')}
            </h1>
            <p className="mt-1 text-base text-ink-muted">
                {t('reviews.admin.subtitle')}
            </p>

            {moduleEnabled ? null : (
                <Alert
                    tone="warning"
                    className="mt-4"
                    title={t('reviews.admin.off.title')}
                >
                    {t('reviews.admin.off.body')}
                </Alert>
            )}

            <nav
                aria-label={t('reviews.admin.title')}
                className="mt-6 flex flex-wrap gap-1 border-b border-line"
            >
                {tabs.map((tab) => (
                    <AppLink
                        key={tab.id}
                        href={tab.href}
                        aria-current={current === tab.id ? 'page' : undefined}
                        className={cn(
                            '-mb-px inline-flex min-h-11 items-center gap-2 border-b-2 px-4 text-base font-medium transition-colors',
                            current === tab.id
                                ? 'border-brand-600 text-brand-800'
                                : 'border-transparent text-ink-muted hover:text-ink',
                        )}
                    >
                        {tab.label}
                        {'count' in tab && tab.count > 0 ? (
                            <span className="rounded-pill bg-warning-bg px-2 text-sm text-warning-fg tabular-nums">
                                {localizeDigits(tab.count, locale)}
                            </span>
                        ) : null}
                    </AppLink>
                ))}
            </nav>
        </>
    );
}
