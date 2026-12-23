import { Lock } from 'lucide-react';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import type { AttachmentFile, TicketMessage } from '@/types/support';
import { AttachmentList } from './AttachmentList';

export type TicketThreadProps = {
    /** The opening request (description + its attachments). */
    opening: {
        author: string;
        body: string;
        created_at: string | null;
        attachments: AttachmentFile[];
    };
    messages: TicketMessage[];
    /** Admin view: real author names and internal notes. */
    forAdmin?: boolean;
};

function formatDateTime(iso: string, locale: 'bn' | 'en'): string {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return new Intl.DateTimeFormat(locale === 'bn' ? 'bn-BD' : 'en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Dhaka',
    }).format(date);
}

type EntryProps = {
    author: string;
    when: string | null;
    body: string;
    attachments: AttachmentFile[];
    tone: 'member' | 'staff' | 'note';
    badge?: string;
};

function Entry({ author, when, body, attachments, tone, badge }: EntryProps) {
    const { locale } = useLocale();

    return (
        <li
            className={cn(
                'rounded-card border p-4 sm:p-5',
                tone === 'member' && 'border-line bg-surface',
                tone === 'staff' && 'border-brand-200 bg-brand-50',
                tone === 'note' && 'border-warning-border bg-warning-bg',
            )}
        >
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                <p className="text-base font-semibold text-ink">{author}</p>
                {badge ? (
                    <span className="inline-flex items-center gap-1 text-sm font-medium text-warning-fg">
                        <Lock aria-hidden="true" className="size-4" />
                        {badge}
                    </span>
                ) : null}
                {when ? (
                    <time dateTime={when} className="text-sm text-ink-muted">
                        {formatDateTime(when, locale)}
                    </time>
                ) : null}
            </div>
            <p className="mt-2 text-base leading-7 break-words whitespace-pre-line text-ink">
                {body}
            </p>
            <AttachmentList files={attachments} />
        </li>
    );
}

/**
 * The conversation, oldest first. Members see their own messages and
 * "Support team" replies; admins see names and the internal notes (clearly
 * marked, never sent to the member).
 */
export function TicketThread({
    opening,
    messages,
    forAdmin = false,
}: TicketThreadProps) {
    const t = useT();
    return (
        <ol aria-label={t('support.thread')} className="space-y-3">
            <Entry
                author={opening.author}
                when={opening.created_at}
                body={opening.body}
                attachments={opening.attachments}
                tone="member"
            />
            {messages.map((message) => {
                const internal = message.is_internal === true;
                const staff = message.from === 'staff';
                const author = forAdmin
                    ? (message.author_name ?? '')
                    : staff
                      ? t('support.team')
                      : t('support.you');

                return (
                    <Entry
                        key={message.id}
                        author={author}
                        when={message.created_at}
                        body={message.body}
                        attachments={message.attachments}
                        tone={internal ? 'note' : staff ? 'staff' : 'member'}
                        badge={
                            internal
                                ? t('support.admin.internalBadge')
                                : undefined
                        }
                    />
                );
            })}
        </ol>
    );
}
