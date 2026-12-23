import { Form, router } from '@inertiajs/react';
import { ArrowLeft, BadgeCheck, MailWarning } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { PageTitle } from '@/components/PageTitle';
import { SellerVerificationBadge } from '@/components/seller/SellerVerificationBadge';
import {
    Alert,
    Badge,
    Button,
    Card,
    CardBody,
    CardHeader,
    CardTitle,
    ConfirmDialog,
    Dialog,
    FormField,
    StatusBadge,
    Textarea,
} from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { formatDate, formatNumber } from '@/lib/format';
import {
    approve,
    block,
    index,
    reactivate,
    reject,
    suspend,
    unverify,
    verify,
} from '@/routes/admin/users';
import type { UserRole, UserStatus } from '@/types/auth';
import type { SellerVerification } from '@/types/seller';
import { useLocalizedUrl } from '../../auth/partials/useLocalizedUrl';

type Action = 'approve' | 'reject' | 'suspend' | 'block' | 'reactivate';
type ReasonAction = 'reject' | 'suspend' | 'block';

type ShowProps = {
    account: {
        id: number;
        name: string;
        email: string;
        phone: string | null;
        status: UserStatus;
        roles: UserRole[];
        email_verified: boolean;
        phone_verified: boolean;
        admin_verified: boolean;
        created_at: string | null;
        approved_at: string | null;
        approved_by: string | null;
        bio: string | null;
        address: string | null;
        locale: string;
        reason: string | null;
        properties_count: number;
    };
    abilities: Record<Action, boolean>;
    verification: SellerVerification & {
        can_verify: boolean;
        can_unverify: boolean;
    };
    history: {
        id: number;
        action: string;
        reason: string | null;
        actor: string | null;
        at: string | null;
    }[];
    reasonMax: number;
};

const routes = { approve, reject, suspend, block, reactivate } as const;

export default function UsersShow({
    account,
    abilities,
    verification,
    history,
    reasonMax,
}: ShowProps) {
    const t = useT();
    const { locale } = useLocale();
    const localized = useLocalizedUrl();
    const [reasonAction, setReasonAction] = useState<ReasonAction | null>(null);
    const [confirmAction, setConfirmAction] = useState<
        'approve' | 'reactivate' | null
    >(null);
    const [verifyAction, setVerifyAction] = useState<
        'verify' | 'unverify' | null
    >(null);
    const [busy, setBusy] = useState(false);

    const runSimple = (action: 'approve' | 'reactivate') => {
        router.post(
            localized(routes[action].url(account.id)),
            {},
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => {
                    setBusy(false);
                    setConfirmAction(null);
                },
            },
        );
    };

    const runVerification = (action: 'verify' | 'unverify') => {
        const route = action === 'verify' ? verify : unverify;

        router.post(
            localized(route.url(account.id)),
            {},
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => {
                    setBusy(false);
                    setVerifyAction(null);
                },
            },
        );
    };

    const facts: [string, ReactNode][] = [
        [
            t('admin.users.col.roles'),
            account.roles.map((r) => t(`role.${r}`)).join(', '),
        ],
        [
            t('auth.field.email'),
            <span key="e" className="break-all">
                {account.email}
            </span>,
        ],
        [t('auth.field.phone'), account.phone ?? '—'],
        [
            t('admin.users.col.joined'),
            account.created_at ? formatDate(account.created_at, locale) : '—',
        ],
        [
            t('admin.users.approvedOn'),
            account.approved_at
                ? `${formatDate(account.approved_at, locale)}${account.approved_by ? ` · ${account.approved_by}` : ''}`
                : '—',
        ],
        [
            t('admin.users.properties'),
            formatNumber(account.properties_count, locale),
        ],
    ];

    return (
        <div className="mx-auto max-w-4xl space-y-6 p-4 sm:p-6 lg:p-8">
            <PageTitle title={account.name} />

            <AppLink
                href={index.url()}
                className="inline-flex min-h-11 items-center gap-2 text-base font-medium text-brand-700 underline-offset-4 hover:underline"
            >
                <ArrowLeft aria-hidden="true" className="size-5" />
                {t('admin.users.back')}
            </AppLink>

            <header className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0 space-y-2">
                    <h1 className="text-2xl font-bold break-words text-ink">
                        {account.name}
                    </h1>
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge status={account.status} />
                        {account.email_verified ? (
                            <Badge
                                tone="success"
                                icon={<BadgeCheck aria-hidden="true" />}
                            >
                                {t('admin.users.emailVerified')}
                            </Badge>
                        ) : (
                            <Badge
                                tone="warning"
                                icon={<MailWarning aria-hidden="true" />}
                            >
                                {t('admin.users.emailUnverified')}
                            </Badge>
                        )}
                    </div>
                </div>
            </header>

            {account.reason && account.status !== 'approved' ? (
                <Alert tone="warning" title={t('admin.users.currentReason')}>
                    <span className="break-words whitespace-pre-line">
                        {account.reason}
                    </span>
                </Alert>
            ) : null}

            <Card as="section" aria-labelledby="user-actions">
                <CardHeader>
                    <CardTitle id="user-actions">
                        {t('admin.users.actions')}
                    </CardTitle>
                </CardHeader>
                <CardBody className="flex flex-wrap gap-3">
                    {abilities.approve ? (
                        <Button onClick={() => setConfirmAction('approve')}>
                            {t('admin.users.action.approve')}
                        </Button>
                    ) : null}
                    {abilities.reactivate ? (
                        <Button onClick={() => setConfirmAction('reactivate')}>
                            {t('admin.users.action.reactivate')}
                        </Button>
                    ) : null}
                    {abilities.reject ? (
                        <Button
                            variant="outline"
                            onClick={() => setReasonAction('reject')}
                        >
                            {t('admin.users.action.reject')}
                        </Button>
                    ) : null}
                    {abilities.suspend ? (
                        <Button
                            variant="outline"
                            onClick={() => setReasonAction('suspend')}
                        >
                            {t('admin.users.action.suspend')}
                        </Button>
                    ) : null}
                    {abilities.block ? (
                        <Button
                            variant="danger"
                            onClick={() => setReasonAction('block')}
                        >
                            {t('admin.users.action.block')}
                        </Button>
                    ) : null}
                    {!Object.values(abilities).some(Boolean) ? (
                        <p className="text-base text-ink-muted">
                            {t('admin.users.noActions')}
                        </p>
                    ) : null}
                </CardBody>
            </Card>

            <Card as="section" aria-labelledby="user-verification">
                <CardHeader>
                    <CardTitle id="user-verification">
                        {t('admin.users.verification.title')}
                    </CardTitle>
                </CardHeader>
                <CardBody className="space-y-4">
                    <div>
                        <p className="mb-1.5 text-sm text-ink-muted">
                            {t('admin.users.verification.current')}
                        </p>
                        <SellerVerificationBadge
                            level={verification.level}
                            explain
                        />
                    </div>
                    {verification.can_verify || verification.can_unverify ? (
                        <div className="flex flex-wrap gap-3">
                            {verification.can_verify ? (
                                <Button
                                    onClick={() => setVerifyAction('verify')}
                                >
                                    {t('admin.users.verification.verify')}
                                </Button>
                            ) : null}
                            {verification.can_unverify ? (
                                <Button
                                    variant="outline"
                                    onClick={() => setVerifyAction('unverify')}
                                >
                                    {t('admin.users.verification.unverify')}
                                </Button>
                            ) : null}
                        </div>
                    ) : null}
                </CardBody>
            </Card>

            <Card as="section" aria-labelledby="user-details">
                <CardHeader>
                    <CardTitle id="user-details">
                        {t('admin.users.details')}
                    </CardTitle>
                </CardHeader>
                <CardBody>
                    <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        {facts.map(([label, value]) => (
                            <div key={label}>
                                <dt className="text-sm text-ink-muted">
                                    {label}
                                </dt>
                                <dd className="text-base font-medium text-ink">
                                    {value}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </CardBody>
            </Card>

            <Card as="section" aria-labelledby="user-history">
                <CardHeader>
                    <CardTitle id="user-history">
                        {t('admin.users.history')}
                    </CardTitle>
                </CardHeader>
                <CardBody>
                    {history.length === 0 ? (
                        <p className="text-base text-ink-muted">
                            {t('admin.users.historyEmpty')}
                        </p>
                    ) : (
                        <ol className="space-y-3">
                            {history.map((entry) => (
                                <li key={entry.id} className="text-base">
                                    <p className="font-medium text-ink">
                                        {t(`admin.users.log.${entry.action}`)}
                                    </p>
                                    <p className="text-sm text-ink-muted">
                                        {entry.actor ?? t('admin.users.system')}
                                        {entry.at
                                            ? ` · ${formatDate(entry.at, locale)}`
                                            : ''}
                                    </p>
                                    {entry.reason ? (
                                        <p className="mt-1 break-words text-ink-muted">
                                            {entry.reason}
                                        </p>
                                    ) : null}
                                </li>
                            ))}
                        </ol>
                    )}
                </CardBody>
            </Card>

            <ConfirmDialog
                open={confirmAction !== null}
                onClose={() => setConfirmAction(null)}
                onConfirm={() => confirmAction && runSimple(confirmAction)}
                title={t(`admin.users.confirm.${confirmAction ?? 'approve'}`, {
                    name: account.name,
                })}
                description={t(
                    `admin.users.confirm.${confirmAction ?? 'approve'}.body`,
                )}
                confirmLabel={t(
                    `admin.users.action.${confirmAction ?? 'approve'}`,
                )}
                loading={busy}
            />

            <ConfirmDialog
                open={verifyAction !== null}
                onClose={() => setVerifyAction(null)}
                onConfirm={() => verifyAction && runVerification(verifyAction)}
                title={t(
                    `admin.users.verification.confirm.${verifyAction ?? 'verify'}`,
                    { name: account.name },
                )}
                description={t(
                    `admin.users.verification.confirm.${verifyAction ?? 'verify'}.body`,
                )}
                confirmLabel={t(
                    `admin.users.verification.${verifyAction ?? 'verify'}`,
                )}
                loading={busy}
            />

            <Dialog
                open={reasonAction !== null}
                onClose={() => setReasonAction(null)}
                title={t(`admin.users.confirm.${reasonAction ?? 'reject'}`, {
                    name: account.name,
                })}
                description={t('admin.users.reasonHint')}
                footer={
                    <>
                        <Button
                            variant="outline"
                            onClick={() => setReasonAction(null)}
                            data-autofocus
                        >
                            {t('common.cancel')}
                        </Button>
                        <Button
                            type="submit"
                            form="status-reason-form"
                            variant={
                                reasonAction === 'block' ? 'danger' : 'primary'
                            }
                        >
                            {t(
                                `admin.users.action.${reasonAction ?? 'reject'}`,
                            )}
                        </Button>
                    </>
                }
            >
                {reasonAction ? (
                    <Form
                        id="status-reason-form"
                        action={localized(routes[reasonAction].url(account.id))}
                        method="post"
                        options={{ preserveScroll: true }}
                        onSuccess={() => setReasonAction(null)}
                    >
                        {({ errors }) => (
                            <FormField
                                label={t('admin.users.reason')}
                                helper={t('admin.users.reasonMax', {
                                    count: reasonMax,
                                })}
                                error={errors.reason}
                                required
                            >
                                <Textarea
                                    name="reason"
                                    maxLength={reasonMax}
                                    rows={4}
                                />
                            </FormField>
                        )}
                    </Form>
                ) : null}
            </Dialog>
        </div>
    );
}

UsersShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
