import { useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, ExternalLink } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { ReportStatusBadge } from '@/components/engagement/ReportStatusBadge';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { PageTitle } from '@/components/PageTitle';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardBody, CardHeader } from '@/components/ui/Card';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { FormField } from '@/components/ui/FormField';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { Textarea } from '@/components/ui/Textarea';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDate } from '@/lib/format';
import { adminNav, publicNav } from '@/lib/nav';
import { AdminLayout } from '@/layouts';
import { dismiss, index, resolve, show } from '@/routes/admin/reports';
import type {
    OtherReport,
    ReportDetail,
    ReportedProperty,
} from '@/types/engagement';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    report: ReportDetail;
    property: ReportedProperty;
    other_reports: OtherReport[];
}>;

const NOTE_MAX = 1000;

const textLink =
    'inline-flex min-h-11 items-center gap-1.5 text-base font-medium text-brand-700 underline-offset-4 hover:underline';

export default function ReportShow() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const { report, property, other_reports: others } = usePage<Props>().props;
    const form = useForm({ note: '' });
    const [confirming, setConfirming] = useState<'resolve' | 'dismiss' | null>(
        null,
    );
    const action = confirming ?? 'resolve';

    const submit = (kind: 'resolve' | 'dismiss') => {
        const target = kind === 'resolve' ? resolve : dismiss;

        form.post(localize(target(report.id).url), {
            preserveScroll: true,
            onFinish: () => setConfirming(null),
        });
    };

    return (
        <>
            <PageTitle
                title={t('engagement.adminReports.show.title', {
                    id: report.id,
                })}
            />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink href={index.url()} className={textLink}>
                    <ArrowLeft aria-hidden="true" className="size-4" />
                    {t('engagement.adminReports.show.back')}
                </AppLink>

                <div className="mt-2 flex flex-wrap items-center gap-3">
                    <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                        {t('engagement.adminReports.show.title', {
                            id: report.id,
                        })}
                    </h1>
                    <ReportStatusBadge status={report.status} />
                </div>

                <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)]">
                    <div className="space-y-6">
                        <Card as="section">
                            <CardHeader>
                                <h2 className="text-lg font-semibold text-ink">
                                    {t(
                                        `engagement.report.reason.${report.reason}`,
                                    )}
                                </h2>
                            </CardHeader>
                            <CardBody className="space-y-3">
                                <dl className="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <dt className="text-sm text-ink-muted">
                                            {t(
                                                'engagement.adminReports.show.reporter',
                                            )}
                                        </dt>
                                        <dd className="text-base text-ink">
                                            {report.reporter_name}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-sm text-ink-muted">
                                            {t(
                                                'engagement.adminReports.show.reportedOn',
                                            )}
                                        </dt>
                                        <dd className="text-base text-ink">
                                            {report.created_at
                                                ? formatDate(
                                                      report.created_at,
                                                      locale,
                                                  )
                                                : ''}
                                        </dd>
                                    </div>
                                </dl>
                                <div>
                                    <h3 className="text-sm text-ink-muted">
                                        {t(
                                            'engagement.adminReports.show.details',
                                        )}
                                    </h3>
                                    <p className="mt-1 text-base break-words whitespace-pre-line text-ink">
                                        {report.details ??
                                            t(
                                                'engagement.adminReports.show.noDetails',
                                            )}
                                    </p>
                                </div>
                                {report.is_closed ? (
                                    <Alert tone="info">
                                        <p>
                                            {report.handled_by
                                                ? t(
                                                      'engagement.adminReports.show.handled',
                                                      {
                                                          name: report.handled_by,
                                                      },
                                                  )
                                                : t(
                                                      'engagement.adminReports.action.closed',
                                                  )}
                                        </p>
                                        {report.resolution_note ? (
                                            <p className="mt-1">
                                                <span className="font-semibold">
                                                    {t(
                                                        'engagement.adminReports.show.note',
                                                    )}
                                                    :{' '}
                                                </span>
                                                {report.resolution_note}
                                            </p>
                                        ) : null}
                                    </Alert>
                                ) : null}
                            </CardBody>
                        </Card>

                        <Card as="section">
                            <CardHeader>
                                <h2 className="text-lg font-semibold text-ink">
                                    {t(
                                        'engagement.adminReports.show.others.title',
                                    )}
                                </h2>
                            </CardHeader>
                            <CardBody>
                                {others.length === 0 ? (
                                    <p className="text-base text-ink-muted">
                                        {t(
                                            'engagement.adminReports.show.others.empty',
                                        )}
                                    </p>
                                ) : (
                                    <ul className="divide-y divide-line">
                                        {others.map((other) => (
                                            <li
                                                key={other.id}
                                                className="flex flex-wrap items-center justify-between gap-2 py-3"
                                            >
                                                <AppLink
                                                    href={show.url(other.id)}
                                                    className="text-base font-medium text-brand-700 underline-offset-4 hover:underline"
                                                >
                                                    {t(
                                                        `engagement.report.reason.${other.reason}`,
                                                    )}
                                                </AppLink>
                                                <span className="text-sm text-ink-muted">
                                                    {other.reporter_name}
                                                    {other.created_at
                                                        ? ` · ${formatDate(other.created_at, locale)}`
                                                        : ''}
                                                </span>
                                                <ReportStatusBadge
                                                    status={other.status}
                                                />
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardBody>
                        </Card>
                    </div>

                    <div className="space-y-6">
                        <Card as="section">
                            <CardHeader>
                                <h2 className="text-lg font-semibold text-ink">
                                    {t('engagement.adminReports.show.listing')}
                                </h2>
                            </CardHeader>
                            <CardBody className="space-y-3">
                                <p className="text-base font-semibold text-ink">
                                    {property.title}
                                </p>
                                <div className="flex flex-wrap items-center gap-2">
                                    <StatusBadge status={property.status} />
                                    {!property.is_public ? (
                                        <Badge tone="warning">
                                            {t(
                                                'engagement.adminReports.show.notPublic',
                                            )}
                                        </Badge>
                                    ) : null}
                                </div>
                                {property.is_deleted ? (
                                    <p className="text-sm text-warning-fg">
                                        {t(
                                            'engagement.adminReports.show.deleted',
                                        )}
                                    </p>
                                ) : null}
                                <p className="text-base text-ink-muted">
                                    {t('engagement.adminReports.show.owner')}:{' '}
                                    <span className="text-ink">
                                        {property.owner_name}
                                    </span>
                                </p>
                                <div className="flex flex-wrap gap-x-4">
                                    {property.slug ? (
                                        <AppLink
                                            href={`${publicNav.properties}/${property.slug}`}
                                            className={textLink}
                                        >
                                            {t(
                                                'engagement.adminReports.show.viewPublic',
                                            )}
                                            <ExternalLink
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                        </AppLink>
                                    ) : null}
                                    {!property.is_deleted ? (
                                        <AppLink
                                            href={`${adminNav.properties}/${property.id}`}
                                            className={textLink}
                                        >
                                            {t('nav.admin.properties')}
                                        </AppLink>
                                    ) : null}
                                </div>
                            </CardBody>
                        </Card>

                        {!report.is_closed ? (
                            <Card as="section">
                                <CardHeader>
                                    <h2 className="text-lg font-semibold text-ink">
                                        {t(
                                            'engagement.adminReports.action.title',
                                        )}
                                    </h2>
                                </CardHeader>
                                <CardBody className="space-y-4">
                                    <FormField
                                        label={t(
                                            'engagement.adminReports.action.noteLabel',
                                        )}
                                        helper={t(
                                            'engagement.adminReports.action.noteHelper',
                                        )}
                                        error={form.errors.note}
                                    >
                                        <Textarea
                                            rows={4}
                                            maxLength={NOTE_MAX}
                                            value={form.data.note}
                                            onChange={(event) =>
                                                form.setData(
                                                    'note',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </FormField>
                                    <div className="flex flex-col gap-2 sm:flex-row lg:flex-col">
                                        <Button
                                            fullWidth
                                            onClick={() =>
                                                setConfirming('resolve')
                                            }
                                        >
                                            {t(
                                                'engagement.adminReports.action.resolve',
                                            )}
                                        </Button>
                                        <Button
                                            fullWidth
                                            variant="outline"
                                            onClick={() =>
                                                setConfirming('dismiss')
                                            }
                                        >
                                            {t(
                                                'engagement.adminReports.action.dismiss',
                                            )}
                                        </Button>
                                    </div>
                                </CardBody>
                            </Card>
                        ) : null}
                    </div>
                </div>
            </div>

            <ConfirmDialog
                open={confirming !== null}
                onClose={() => setConfirming(null)}
                onConfirm={() => confirming && submit(confirming)}
                title={t(
                    `engagement.adminReports.action.${action}Confirm.title`,
                )}
                description={t(
                    `engagement.adminReports.action.${action}Confirm.body`,
                )}
                confirmLabel={t(`engagement.adminReports.action.${action}`)}
                destructive={confirming === 'dismiss'}
                loading={form.processing}
            />
        </>
    );
}

ReportShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
