import { router } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { useState } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { Badge, Button, ButtonLink, EmptyState } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate } from '@/lib/format';
import { edit, index, renew } from '@/routes/seller/properties';
import type { AttentionItem, AttentionReason } from '@/types/dashboard';

const reasonTone: Record<AttentionReason, 'danger' | 'warning'> = {
    rejected: 'danger',
    changes_requested: 'warning',
    expiring: 'warning',
    expired: 'danger',
};

export type AttentionListProps = {
    items: AttentionItem[];
    total: number;
};

/**
 * Listings that need the seller: rejected, changes requested, expiring within
 * a week or expired. Each row has one clear next step.
 */
export function AttentionList({ items, total }: AttentionListProps) {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const [renewing, setRenewing] = useState<number | null>(null);

    if (items.length === 0) {
        return (
            <EmptyState
                icon={<CircleCheck />}
                title={t('dashboard.attention.empty')}
                headingAs="h3"
                className="py-8"
            />
        );
    }

    const renewListing = (id: number) => {
        setRenewing(id);
        router.post(
            localize(renew.url(id)),
            {},
            {
                preserveScroll: true,
                onFinish: () => setRenewing(null),
            },
        );
    };

    return (
        <div className="space-y-3">
            <ul className="space-y-3">
                {items.map((item) => (
                    <li
                        key={item.id}
                        className="flex flex-col gap-3 rounded-control border border-line p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div className="min-w-0 space-y-1">
                            <p
                                className="line-clamp-2 text-base font-semibold text-ink"
                                title={item.title}
                            >
                                {item.title}
                            </p>
                            <Badge tone={reasonTone[item.reason]}>
                                {t(
                                    `dashboard.attention.reason.${item.reason}`,
                                    {
                                        date: item.expires_at
                                            ? formatDate(
                                                  item.expires_at,
                                                  locale,
                                              )
                                            : '',
                                    },
                                )}
                            </Badge>
                            {item.note ? (
                                <p className="text-sm break-words text-ink-muted">
                                    {item.note}
                                </p>
                            ) : null}
                        </div>
                        {item.reason === 'rejected' ||
                        item.reason === 'changes_requested' ? (
                            <ButtonLink
                                href={edit.url(item.id)}
                                variant="outline"
                                size="sm"
                                className="shrink-0"
                            >
                                {t('dashboard.attention.fix')}
                            </ButtonLink>
                        ) : (
                            <Button
                                variant="outline"
                                size="sm"
                                className="shrink-0"
                                loading={renewing === item.id}
                                onClick={() => renewListing(item.id)}
                            >
                                {item.status === 'expired'
                                    ? t('dashboard.attention.renewForReview')
                                    : t('dashboard.attention.renew')}
                            </Button>
                        )}
                    </li>
                ))}
            </ul>
            {total > items.length ? (
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center text-base font-semibold text-brand-700 underline-offset-4 hover:underline"
                >
                    {t('dashboard.attention.more', {
                        count: total - items.length,
                    })}
                </AppLink>
            ) : null}
        </div>
    );
}
