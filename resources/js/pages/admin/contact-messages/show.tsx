import { router, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { PageTitle } from '@/components/PageTitle';
import { AttachmentList } from '@/components/support/AttachmentList';
import { ContactStatusBadge } from '@/components/support/badges';
import { Button } from '@/components/ui/Button';
import { Card, CardBody, CardHeader } from '@/components/ui/Card';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate } from '@/lib/format';
import { AdminLayout } from '@/layouts';
import { index, update } from '@/routes/admin/contact-messages';
import type { PageProps } from '@/types/shared';
import type {
    ContactMessageDetail,
    ContactMessageStatus,
} from '@/types/support';

type Props = PageProps<{
    message: ContactMessageDetail;
    statuses: ContactMessageStatus[];
}>;

export default function ContactMessageShow() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const { message, statuses } = usePage<Props>().props;

    const mark = (status: ContactMessageStatus) => {
        router.patch(
            localize(update.url(message.id)),
            { status },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <PageTitle title={message.subject} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center gap-1.5 text-base font-medium text-brand-700 underline-offset-4 hover:underline"
                >
                    <ArrowLeft aria-hidden="true" className="size-4" />
                    {t('support.contactAdmin.back')}
                </AppLink>

                <div className="mt-2 flex flex-wrap items-center gap-3">
                    <h1 className="text-2xl font-semibold break-words text-ink sm:text-3xl">
                        {message.subject}
                    </h1>
                    <ContactStatusBadge status={message.status} />
                </div>

                <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
                    <Card as="section">
                        <CardHeader>
                            <h2 className="text-lg font-semibold text-ink">
                                {t('support.contactAdmin.message')}
                            </h2>
                        </CardHeader>
                        <CardBody>
                            <p className="text-base leading-7 break-words whitespace-pre-line text-ink">
                                {message.message}
                            </p>
                            {message.attachment ? (
                                <AttachmentList
                                    files={[
                                        {
                                            id: message.id,
                                            name:
                                                message.attachment.name ??
                                                t('support.attachments'),
                                            mime: message.attachment.mime ?? '',
                                            size: message.attachment.size ?? 0,
                                            url: message.attachment.url,
                                        },
                                    ]}
                                />
                            ) : null}
                        </CardBody>
                    </Card>

                    <div className="space-y-6">
                        <Card as="section">
                            <CardHeader>
                                <h2 className="text-lg font-semibold text-ink">
                                    {t('support.contactAdmin.sender')}
                                </h2>
                            </CardHeader>
                            <CardBody className="space-y-1 text-base">
                                <p className="font-semibold text-ink">
                                    {message.name}
                                </p>
                                <p className="break-all">
                                    <a
                                        href={`mailto:${message.email}`}
                                        className="text-brand-700 underline underline-offset-4"
                                    >
                                        {message.email}
                                    </a>
                                </p>
                                {message.phone ? (
                                    <p className="text-ink-muted" dir="ltr">
                                        {message.phone}
                                    </p>
                                ) : null}
                                <p className="text-sm text-ink-muted">
                                    {message.member
                                        ? t('support.contactAdmin.member', {
                                              name: message.member.name,
                                          })
                                        : t('support.contactAdmin.guest')}
                                </p>
                                {message.created_at ? (
                                    <p className="text-sm text-ink-muted">
                                        {t('support.contactAdmin.received', {
                                            date: formatDate(
                                                message.created_at,
                                                locale,
                                            ),
                                        })}
                                    </p>
                                ) : null}
                                {message.handled_by && message.handled_at ? (
                                    <p className="text-sm text-ink-muted">
                                        {t('support.contactAdmin.handled', {
                                            name: message.handled_by,
                                            date: formatDate(
                                                message.handled_at,
                                                locale,
                                            ),
                                        })}
                                    </p>
                                ) : null}
                            </CardBody>
                        </Card>

                        <Card as="section">
                            <CardHeader>
                                <h2 className="text-lg font-semibold text-ink">
                                    {t('support.contactAdmin.markAs')}
                                </h2>
                            </CardHeader>
                            <CardBody className="flex flex-col gap-2">
                                {statuses.map((status) => (
                                    <Button
                                        key={status}
                                        variant={
                                            status === message.status
                                                ? 'secondary'
                                                : 'outline'
                                        }
                                        aria-pressed={status === message.status}
                                        disabled={status === message.status}
                                        onClick={() => mark(status)}
                                    >
                                        {t(`support.contactStatus.${status}`)}
                                    </Button>
                                ))}
                            </CardBody>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}

ContactMessageShow.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
