import { MessageSquare } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { InquiryStatusBadge } from '@/components/engagement/InquiryStatusBadge';
import { EmptyState } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { formatRelativeTime } from '@/lib/format';
import type { DashboardInquiry } from '@/types/dashboard';

export type InquiryListProps = {
    inquiries: DashboardInquiry[];
    /** Where each row leads (the inbox on the right tab). */
    href: string;
    /** Names the counterpart, e.g. "From Rahim". */
    counterpartLabel: (name: string) => string;
    emptyTitle: string;
};

/** Compact inquiry rows. Names and message excerpts only, never contact data. */
export function InquiryList({
    inquiries,
    href,
    counterpartLabel,
    emptyTitle,
}: InquiryListProps) {
    const { locale } = useLocale();

    if (inquiries.length === 0) {
        return (
            <EmptyState
                icon={<MessageSquare />}
                title={emptyTitle}
                headingAs="h3"
                className="py-8"
            />
        );
    }

    return (
        <ul className="-my-2 divide-y divide-line">
            {inquiries.map((inquiry) => (
                <li key={inquiry.id}>
                    <AppLink
                        href={href}
                        className="flex min-h-11 flex-col gap-1 rounded-control py-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4"
                    >
                        <span className="min-w-0 space-y-0.5">
                            <span
                                className="line-clamp-2 block text-base font-semibold text-ink"
                                title={inquiry.property_title}
                            >
                                {inquiry.property_title}
                            </span>
                            <span className="block text-sm text-ink-muted">
                                {counterpartLabel(inquiry.counterpart_name)}
                                {inquiry.created_at
                                    ? ` · ${formatRelativeTime(inquiry.created_at, locale)}`
                                    : ''}
                            </span>
                            {inquiry.message ? (
                                <span className="block text-sm break-words text-ink-muted">
                                    {inquiry.message}
                                </span>
                            ) : null}
                        </span>
                        <span className="shrink-0">
                            <InquiryStatusBadge status={inquiry.status} />
                        </span>
                    </AppLink>
                </li>
            ))}
        </ul>
    );
}
