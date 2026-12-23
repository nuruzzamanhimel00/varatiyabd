import { useForm, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { PageTitle } from '@/components/PageTitle';
import {
    TicketPriorityBadge,
    TicketStatusBadge,
} from '@/components/support/badges';
import { ErrorSummary } from '@/components/support/ErrorSummary';
import { FileField } from '@/components/support/FileField';
import { TicketThread } from '@/components/support/TicketThread';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { Card, CardBody, CardHeader } from '@/components/ui/Card';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { FormField } from '@/components/ui/FormField';
import { Textarea } from '@/components/ui/Textarea';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate, localizeDigits } from '@/lib/format';
import { DashboardLayout } from '@/layouts';
import { close, index, reply } from '@/routes/support';
import type { PageProps } from '@/types/shared';
import type { TicketDetail, TicketMessage } from '@/types/support';

type Props = PageProps<{
    ticket: TicketDetail;
    messages: TicketMessage[];
    limits: {
        body_max: number;
        attachment_max_kb: number;
        attachment_max_count: number;
    };
}>;

const BODY_ID = 'ticket-reply-body';
const FILES_ID = 'ticket-reply-files';

export default function SupportShow() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const { ticket, messages, limits } = usePage<Props>().props;
    const [confirmingClose, setConfirmingClose] = useState(false);
    const form = useForm<{ body: string; attachments: File[] }>({
        body: '',
        attachments: [],
    });
    const closing = useForm({});

    const errors = form.errors as Record<string, string>;
    const attachmentError =
        errors.attachments ??
        Object.entries(errors).find(([key]) =>
            key.startsWith('attachments.'),
        )?.[1];

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(localize(reply.url(ticket.id)), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const closeTicket = () => {
        closing.post(localize(close.url(ticket.id)), {
            preserveScroll: true,
            onFinish: () => setConfirmingClose(false),
        });
    };

    return (
        <>
            <PageTitle title={`${ticket.number} · ${ticket.subject}`} />
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center gap-1.5 text-base font-medium text-brand-700 underline-offset-4 hover:underline"
                >
                    <ArrowLeft aria-hidden="true" className="size-4" />
                    {t('support.back')}
                </AppLink>

                <p className="mt-2 text-sm font-medium text-ink-muted">
                    {localizeDigits(ticket.number, locale)}
                </p>
                <h1 className="text-2xl font-semibold break-words text-ink sm:text-3xl">
                    {ticket.subject}
                </h1>
                <div className="mt-3 flex flex-wrap items-center gap-2">
                    <TicketStatusBadge status={ticket.status} />
                    <TicketPriorityBadge priority={ticket.priority} />
                    <span className="text-sm text-ink-muted">
                        {t(`support.category.${ticket.category}`)}
                        {ticket.created_at
                            ? ` · ${t('support.opened', {
                                  date: formatDate(ticket.created_at, locale),
                              })}`
                            : ''}
                    </span>
                </div>

                {ticket.property ? (
                    <p className="mt-3 text-base text-ink-muted">
                        {t('support.aboutListing')}:{' '}
                        {ticket.property.url ? (
                            <AppLink
                                href={ticket.property.url}
                                className="font-medium text-brand-700 underline underline-offset-4"
                            >
                                {ticket.property.title}
                            </AppLink>
                        ) : (
                            <span className="font-medium text-ink">
                                {ticket.property.title}
                            </span>
                        )}
                    </p>
                ) : null}

                {ticket.status === 'resolved' ? (
                    <Alert tone="success" className="mt-4">
                        {t('support.show.resolvedNotice')}
                    </Alert>
                ) : null}
                {ticket.status === 'waiting_for_user' ? (
                    <Alert tone="info" className="mt-4">
                        {t('support.show.waitingNotice')}
                    </Alert>
                ) : null}
                {ticket.status === 'closed' ? (
                    <Alert tone="info" className="mt-4">
                        {t('support.show.closedNotice')}
                    </Alert>
                ) : null}

                <div className="mt-6">
                    <TicketThread
                        opening={{
                            author: t('support.you'),
                            body: ticket.description,
                            created_at: ticket.created_at,
                            attachments: ticket.attachments,
                        }}
                        messages={messages}
                    />
                </div>

                {ticket.can_reply ? (
                    <Card as="section" className="mt-6">
                        <CardHeader>
                            <h2 className="text-lg font-semibold text-ink">
                                {t('support.show.replyTitle')}
                            </h2>
                        </CardHeader>
                        <CardBody>
                            <form
                                onSubmit={submit}
                                noValidate
                                className="space-y-5"
                                aria-busy={form.processing}
                            >
                                <ErrorSummary
                                    errors={errors}
                                    fields={{
                                        body: {
                                            id: BODY_ID,
                                            label: t('support.show.replyLabel'),
                                        },
                                        attachments: {
                                            id: FILES_ID,
                                            label: t('support.attachments'),
                                        },
                                    }}
                                />
                                <FormField
                                    id={BODY_ID}
                                    label={t('support.show.replyLabel')}
                                    required
                                    helper={
                                        ticket.status === 'resolved'
                                            ? t('support.show.reopenHint')
                                            : undefined
                                    }
                                    error={errors.body}
                                >
                                    <Textarea
                                        name="body"
                                        rows={5}
                                        maxLength={limits.body_max}
                                        value={form.data.body}
                                        onChange={(event) =>
                                            form.setData(
                                                'body',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                                <FileField
                                    id={FILES_ID}
                                    label={t('support.attachments')}
                                    helper={t('support.files.helper', {
                                        max: limits.attachment_max_count,
                                        size: localizeDigits(
                                            Math.round(
                                                limits.attachment_max_kb / 1024,
                                            ),
                                            locale,
                                        ),
                                    })}
                                    error={attachmentError}
                                    files={form.data.attachments}
                                    onChange={(files) =>
                                        form.setData('attachments', files)
                                    }
                                    maxCount={limits.attachment_max_count}
                                    maxKb={limits.attachment_max_kb}
                                />
                                <div className="flex flex-col gap-3 sm:flex-row">
                                    <Button
                                        type="submit"
                                        loading={form.processing}
                                    >
                                        {form.processing
                                            ? t('support.show.sending')
                                            : t('support.show.send')}
                                    </Button>
                                    {ticket.can_close ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() =>
                                                setConfirmingClose(true)
                                            }
                                        >
                                            {t('support.show.close')}
                                        </Button>
                                    ) : null}
                                </div>
                            </form>
                        </CardBody>
                    </Card>
                ) : null}
            </div>

            <ConfirmDialog
                open={confirmingClose}
                onClose={() => setConfirmingClose(false)}
                onConfirm={closeTicket}
                title={t('support.show.closeConfirm.title')}
                description={t('support.show.closeConfirm.body')}
                confirmLabel={t('support.show.close')}
                destructive
                loading={closing.processing}
            />
        </>
    );
}

SupportShow.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
