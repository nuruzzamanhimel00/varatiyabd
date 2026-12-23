import { router, useForm, usePage } from '@inertiajs/react';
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
import { FormField } from '@/components/ui/FormField';
import { Select } from '@/components/ui/Select';
import { Textarea } from '@/components/ui/Textarea';
import { useAuth } from '@/hooks/useAuth';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate, localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminLayout } from '@/layouts';
import {
    assign,
    index,
    note,
    priority as setPriority,
    reply,
    status as setStatus,
} from '@/routes/admin/support';
import type { PageProps } from '@/types/shared';
import type {
    AdminOption,
    AdminTicketDetail,
    TicketMessage,
    TicketPriority,
    TicketStatus,
} from '@/types/support';

type Props = PageProps<{
    ticket: AdminTicketDetail;
    messages: TicketMessage[];
    admins: AdminOption[];
    statuses: TicketStatus[];
    reply_statuses: TicketStatus[];
    priorities: TicketPriority[];
    limits: {
        body_max: number;
        attachment_max_kb: number;
        attachment_max_count: number;
    };
}>;

type Mode = 'reply' | 'note';

const BODY_ID = 'admin-ticket-body';
const FILES_ID = 'admin-ticket-files';

export default function AdminSupportShow() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const { user } = useAuth();
    const {
        ticket,
        messages,
        admins,
        statuses,
        reply_statuses,
        priorities,
        limits,
    } = usePage<Props>().props;
    const [mode, setMode] = useState<Mode>('reply');

    const composer = useForm<{
        body: string;
        status: TicketStatus;
        attachments: File[];
    }>({ body: '', status: 'waiting_for_user', attachments: [] });
    const statusForm = useForm<{ status: TicketStatus }>({
        status: ticket.status,
    });
    const priorityForm = useForm<{ priority: TicketPriority }>({
        priority: ticket.priority,
    });
    const assignForm = useForm<{ admin_id: string }>({
        admin_id: ticket.assigned_admin_id
            ? String(ticket.assigned_admin_id)
            : '',
    });

    const errors = composer.errors as Record<string, string>;
    const attachmentError =
        errors.attachments ??
        Object.entries(errors).find(([key]) =>
            key.startsWith('attachments.'),
        )?.[1];

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (mode === 'note') {
            composer.transform((data) => ({ body: data.body }));
            composer.post(localize(note.url(ticket.id)), {
                preserveScroll: true,
                onSuccess: () => composer.reset('body'),
            });

            return;
        }

        composer.transform((data) => data);
        composer.post(localize(reply.url(ticket.id)), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => composer.reset('body', 'attachments'),
        });
    };

    const post = (
        form: { post: (url: string, options: object) => void },
        url: string,
    ) => form.post(localize(url), { preserveScroll: true });

    const canAssignToMe = user !== null && ticket.assigned_admin_id !== user.id;

    return (
        <>
            <PageTitle title={`${ticket.number} · ${ticket.subject}`} />
            <div className="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center gap-1.5 text-base font-medium text-brand-700 underline-offset-4 hover:underline"
                >
                    <ArrowLeft aria-hidden="true" className="size-4" />
                    {t('support.admin.back')}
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

                <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
                    <div className="min-w-0 space-y-6">
                        <TicketThread
                            forAdmin
                            opening={{
                                author: ticket.owner.name,
                                body: ticket.description,
                                created_at: ticket.created_at,
                                attachments: ticket.attachments,
                            }}
                            messages={messages}
                        />

                        <Card as="section">
                            <CardHeader>
                                <div
                                    role="radiogroup"
                                    aria-label={t('support.admin.composer')}
                                    className="flex flex-wrap gap-2"
                                >
                                    {(['reply', 'note'] as const).map(
                                        (option) => (
                                            <button
                                                key={option}
                                                type="button"
                                                role="radio"
                                                aria-checked={mode === option}
                                                onClick={() => setMode(option)}
                                                className={cn(
                                                    'inline-flex min-h-11 items-center rounded-pill border px-4 text-base font-medium transition-colors',
                                                    mode === option
                                                        ? 'border-brand-600 bg-brand-100 text-brand-800'
                                                        : 'border-line-strong bg-surface text-ink-muted hover:text-ink',
                                                )}
                                            >
                                                {t(
                                                    `support.admin.mode.${option}`,
                                                )}
                                            </button>
                                        ),
                                    )}
                                </div>
                            </CardHeader>
                            <CardBody>
                                {mode === 'reply' && !ticket.can_reply ? (
                                    <Alert tone="info">
                                        {t('support.admin.closedNotice')}
                                    </Alert>
                                ) : (
                                    <form
                                        onSubmit={submit}
                                        noValidate
                                        className="space-y-5"
                                        aria-busy={composer.processing}
                                    >
                                        <ErrorSummary
                                            errors={errors}
                                            fields={{
                                                body: {
                                                    id: BODY_ID,
                                                    label: t(
                                                        'support.show.replyLabel',
                                                    ),
                                                },
                                                status: {
                                                    id: 'admin-reply-status',
                                                    label: t(
                                                        'support.admin.nextStatus',
                                                    ),
                                                },
                                                attachments: {
                                                    id: FILES_ID,
                                                    label: t(
                                                        'support.attachments',
                                                    ),
                                                },
                                            }}
                                        />
                                        {mode === 'note' ? (
                                            <Alert tone="warning">
                                                {t('support.admin.noteWarning')}
                                            </Alert>
                                        ) : null}
                                        <FormField
                                            id={BODY_ID}
                                            label={
                                                mode === 'note'
                                                    ? t(
                                                          'support.admin.noteLabel',
                                                      )
                                                    : t(
                                                          'support.admin.replyLabel',
                                                      )
                                            }
                                            required
                                            error={errors.body}
                                        >
                                            <Textarea
                                                name="body"
                                                rows={5}
                                                maxLength={limits.body_max}
                                                value={composer.data.body}
                                                onChange={(event) =>
                                                    composer.setData(
                                                        'body',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                        {mode === 'reply' ? (
                                            <>
                                                <FormField
                                                    id="admin-reply-status"
                                                    label={t(
                                                        'support.admin.nextStatus',
                                                    )}
                                                    helper={t(
                                                        'support.admin.nextStatusHelper',
                                                    )}
                                                    error={errors.status}
                                                >
                                                    <Select
                                                        name="status"
                                                        value={
                                                            composer.data.status
                                                        }
                                                        onChange={(event) =>
                                                            composer.setData(
                                                                'status',
                                                                event.target
                                                                    .value as TicketStatus,
                                                            )
                                                        }
                                                    >
                                                        {reply_statuses.map(
                                                            (status) => (
                                                                <option
                                                                    key={status}
                                                                    value={
                                                                        status
                                                                    }
                                                                >
                                                                    {t(
                                                                        `support.status.${status}`,
                                                                    )}
                                                                </option>
                                                            ),
                                                        )}
                                                    </Select>
                                                </FormField>
                                                <FileField
                                                    id={FILES_ID}
                                                    label={t(
                                                        'support.attachments',
                                                    )}
                                                    helper={t(
                                                        'support.files.helper',
                                                        {
                                                            max: limits.attachment_max_count,
                                                            size: localizeDigits(
                                                                Math.round(
                                                                    limits.attachment_max_kb /
                                                                        1024,
                                                                ),
                                                                locale,
                                                            ),
                                                        },
                                                    )}
                                                    error={attachmentError}
                                                    files={
                                                        composer.data
                                                            .attachments
                                                    }
                                                    onChange={(files) =>
                                                        composer.setData(
                                                            'attachments',
                                                            files,
                                                        )
                                                    }
                                                    maxCount={
                                                        limits.attachment_max_count
                                                    }
                                                    maxKb={
                                                        limits.attachment_max_kb
                                                    }
                                                />
                                            </>
                                        ) : null}
                                        <Button
                                            type="submit"
                                            loading={composer.processing}
                                        >
                                            {mode === 'note'
                                                ? t('support.admin.saveNote')
                                                : t('support.show.send')}
                                        </Button>
                                    </form>
                                )}
                            </CardBody>
                        </Card>
                    </div>

                    <div className="space-y-6">
                        <Card as="section">
                            <CardHeader>
                                <h2 className="text-lg font-semibold text-ink">
                                    {t('support.admin.member')}
                                </h2>
                            </CardHeader>
                            <CardBody className="space-y-1 text-base">
                                <p className="font-semibold text-ink">
                                    {ticket.owner.name}
                                </p>
                                <p className="break-all text-ink-muted">
                                    {ticket.owner.email}
                                </p>
                                {ticket.owner.phone ? (
                                    <p className="text-ink-muted" dir="ltr">
                                        {ticket.owner.phone}
                                    </p>
                                ) : null}
                                {ticket.property ? (
                                    <p className="pt-2 text-ink-muted">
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
                            </CardBody>
                        </Card>

                        <Card as="section">
                            <CardHeader>
                                <h2 className="text-lg font-semibold text-ink">
                                    {t('support.admin.manage')}
                                </h2>
                            </CardHeader>
                            <CardBody className="space-y-5">
                                <form
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        post(
                                            statusForm,
                                            setStatus.url(ticket.id),
                                        );
                                    }}
                                    className="space-y-2"
                                >
                                    <FormField
                                        label={t('support.admin.status')}
                                        error={statusForm.errors.status}
                                    >
                                        <Select
                                            name="status"
                                            value={statusForm.data.status}
                                            onChange={(event) =>
                                                statusForm.setData(
                                                    'status',
                                                    event.target
                                                        .value as TicketStatus,
                                                )
                                            }
                                        >
                                            {statuses.map((status) => (
                                                <option
                                                    key={status}
                                                    value={status}
                                                >
                                                    {t(
                                                        `support.status.${status}`,
                                                    )}
                                                </option>
                                            ))}
                                        </Select>
                                    </FormField>
                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="outline"
                                        loading={statusForm.processing}
                                        disabled={
                                            statusForm.data.status ===
                                            ticket.status
                                        }
                                    >
                                        {t('support.admin.apply')}
                                    </Button>
                                </form>

                                <form
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        post(
                                            priorityForm,
                                            setPriority.url(ticket.id),
                                        );
                                    }}
                                    className="space-y-2"
                                >
                                    <FormField
                                        label={t('support.admin.priority')}
                                        error={priorityForm.errors.priority}
                                    >
                                        <Select
                                            name="priority"
                                            value={priorityForm.data.priority}
                                            onChange={(event) =>
                                                priorityForm.setData(
                                                    'priority',
                                                    event.target
                                                        .value as TicketPriority,
                                                )
                                            }
                                        >
                                            {priorities.map((priority) => (
                                                <option
                                                    key={priority}
                                                    value={priority}
                                                >
                                                    {t(
                                                        `support.priority.${priority}`,
                                                    )}
                                                </option>
                                            ))}
                                        </Select>
                                    </FormField>
                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="outline"
                                        loading={priorityForm.processing}
                                        disabled={
                                            priorityForm.data.priority ===
                                            ticket.priority
                                        }
                                    >
                                        {t('support.admin.apply')}
                                    </Button>
                                </form>

                                <form
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        post(assignForm, assign.url(ticket.id));
                                    }}
                                    className="space-y-2"
                                >
                                    <FormField
                                        label={t('support.admin.assignee')}
                                        helper={
                                            ticket.assignee_name
                                                ? t(
                                                      'support.admin.assignedTo',
                                                      {
                                                          name: ticket.assignee_name,
                                                      },
                                                  )
                                                : t('support.admin.unassigned')
                                        }
                                        error={assignForm.errors.admin_id}
                                    >
                                        <Select
                                            name="admin_id"
                                            value={assignForm.data.admin_id}
                                            onChange={(event) =>
                                                assignForm.setData(
                                                    'admin_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="" disabled>
                                                {t('support.admin.chooseAdmin')}
                                            </option>
                                            {admins.map((admin) => (
                                                <option
                                                    key={admin.id}
                                                    value={String(admin.id)}
                                                >
                                                    {admin.name}
                                                </option>
                                            ))}
                                        </Select>
                                    </FormField>
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="outline"
                                            loading={assignForm.processing}
                                            disabled={
                                                assignForm.data.admin_id ===
                                                    '' ||
                                                assignForm.data.admin_id ===
                                                    String(
                                                        ticket.assigned_admin_id ??
                                                            '',
                                                    )
                                            }
                                        >
                                            {t('support.admin.assign')}
                                        </Button>
                                        {canAssignToMe && user ? (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    router.post(
                                                        localize(
                                                            assign.url(
                                                                ticket.id,
                                                            ),
                                                        ),
                                                        { admin_id: user.id },
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                {t('support.admin.assignMe')}
                                            </Button>
                                        ) : null}
                                    </div>
                                </form>
                            </CardBody>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}

AdminSupportShow.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
