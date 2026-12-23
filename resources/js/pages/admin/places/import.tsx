import { useForm, usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck, Copy } from 'lucide-react';
import type { ChangeEvent, FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { PageTitle } from '@/components/PageTitle';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardBody } from '@/components/ui/Card';
import { Checkbox } from '@/components/ui/Checkbox';
import { FormField } from '@/components/ui/FormField';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatNumber } from '@/lib/format';
import { AdminLayout } from '@/layouts';
import { index } from '@/routes/admin/places';
import { preview as previewRoute, store } from '@/routes/admin/places/import';
import type { ImportPreview, ImportRowState } from '@/types/places';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    preview: ImportPreview | null;
    limits: { max_rows: number; max_kb: number };
    columns: string[];
}>;

const stateStyles: Record<
    ImportRowState,
    { tone: 'success' | 'warning' | 'danger'; icon: ReactNode }
> = {
    ready: { tone: 'success', icon: <CircleCheck aria-hidden="true" /> },
    duplicate: { tone: 'warning', icon: <Copy aria-hidden="true" /> },
    invalid: { tone: 'danger', icon: <CircleAlert aria-hidden="true" /> },
};

export default function PlacesImport() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const { preview, limits, columns } = usePage<Props>().props;

    const upload = useForm<{ file: File | null }>({ file: null });
    const commit = useForm({
        token: preview?.token ?? '',
        mark_verified: false,
        confirm_licensed: false,
    });
    const uploadErrors = upload.errors as Record<string, string>;
    const commitErrors = commit.errors as Record<string, string>;

    const submitUpload = (event: FormEvent) => {
        event.preventDefault();
        upload.post(localize(previewRoute.url()), { forceFormData: true });
    };

    const submitCommit = (event: FormEvent) => {
        event.preventDefault();
        commit.transform((data) => ({
            ...data,
            token: preview?.token ?? '',
        }));
        commit.post(localize(store.url()));
    };

    return (
        <>
            <PageTitle title={t('places.import.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center text-base text-brand-700 underline-offset-4 hover:underline"
                >
                    {t('places.back')}
                </AppLink>
                <h1 className="mt-2 text-2xl font-semibold text-ink sm:text-3xl">
                    {t('places.import.title')}
                </h1>
                <p className="mt-1 max-w-prose text-base text-ink-muted">
                    {t('places.import.subtitle')}
                </p>

                <Alert
                    tone="info"
                    className="mt-4"
                    title={t('places.import.licenceTitle')}
                >
                    {t('places.import.licenceBody')}
                </Alert>

                <Card className="mt-6">
                    <CardBody>
                        <form
                            onSubmit={submitUpload}
                            noValidate
                            aria-busy={upload.processing}
                            className="space-y-4"
                        >
                            <p className="text-sm text-ink-muted">
                                {t('places.import.columns')}{' '}
                                <code dir="ltr" className="break-words">
                                    {columns.join(', ')}
                                </code>
                            </p>
                            <p className="text-sm text-ink-muted">
                                {t('places.import.limits', {
                                    rows: formatNumber(limits.max_rows, locale),
                                    kb: formatNumber(limits.max_kb, locale),
                                })}
                            </p>
                            <FormField
                                id="place-import-file"
                                label={t('places.import.file')}
                                required
                                error={uploadErrors.file}
                            >
                                <input
                                    type="file"
                                    name="file"
                                    accept=".csv,text/csv"
                                    onChange={(
                                        event: ChangeEvent<HTMLInputElement>,
                                    ) =>
                                        upload.setData(
                                            'file',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                    className="block min-h-11 w-full cursor-pointer rounded-control border border-line-strong bg-surface text-base text-ink file:mr-3 file:min-h-11 file:cursor-pointer file:border-0 file:bg-brand-100 file:px-4 file:py-2 file:text-base file:font-semibold file:text-brand-800 hover:file:bg-brand-200 focus-visible:outline-2 focus-visible:outline-brand-600"
                                />
                            </FormField>
                            <Button
                                type="submit"
                                loading={upload.processing}
                                disabled={upload.data.file === null}
                            >
                                {t('places.import.preview')}
                            </Button>
                        </form>
                    </CardBody>
                </Card>

                {preview ? (
                    <section
                        aria-labelledby="place-import-preview"
                        className="mt-8 space-y-4"
                    >
                        <h2
                            id="place-import-preview"
                            className="text-xl font-semibold text-ink"
                        >
                            {t('places.import.previewTitle')}
                        </h2>
                        <p
                            role="status"
                            className="flex flex-wrap gap-x-4 gap-y-1 text-base text-ink"
                        >
                            <span>
                                {t('places.import.total', {
                                    count: formatNumber(
                                        preview.summary.total,
                                        locale,
                                    ),
                                })}
                            </span>
                            <span>
                                {t('places.import.ready', {
                                    count: formatNumber(
                                        preview.summary.ready,
                                        locale,
                                    ),
                                })}
                            </span>
                            <span>
                                {t('places.import.duplicate', {
                                    count: formatNumber(
                                        preview.summary.duplicate,
                                        locale,
                                    ),
                                })}
                            </span>
                            <span>
                                {t('places.import.invalid', {
                                    count: formatNumber(
                                        preview.summary.invalid,
                                        locale,
                                    ),
                                })}
                            </span>
                        </p>

                        <div className="overflow-x-auto rounded-card border border-line bg-surface">
                            <table className="w-full min-w-[40rem] text-start text-base">
                                <caption className="sr-only">
                                    {t('places.import.previewTitle')}
                                </caption>
                                <thead className="bg-surface-sunken text-sm text-ink-muted">
                                    <tr>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-start"
                                        >
                                            {t('places.import.line')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-start"
                                        >
                                            {t('places.import.result')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-start"
                                        >
                                            {t('places.field.nameEn')} /{' '}
                                            {t('places.field.nameBn')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-start"
                                        >
                                            {t('places.field.category')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-start"
                                        >
                                            {t('places.import.details')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-line">
                                    {preview.rows.map((row) => {
                                        const style = stateStyles[row.state];

                                        return (
                                            <tr
                                                key={row.line}
                                                className="align-top"
                                            >
                                                <td className="px-3 py-2 tabular-nums">
                                                    {formatNumber(
                                                        row.line,
                                                        locale,
                                                    )}
                                                </td>
                                                <td className="px-3 py-2">
                                                    <Badge
                                                        tone={style.tone}
                                                        icon={style.icon}
                                                    >
                                                        {t(
                                                            `places.import.state.${row.state}`,
                                                        )}
                                                    </Badge>
                                                </td>
                                                <td className="px-3 py-2 break-words">
                                                    {row.name_en ??
                                                        row.name_bn ??
                                                        '-'}
                                                    {row.name_en &&
                                                    row.name_bn ? (
                                                        <span className="block text-sm text-ink-muted">
                                                            {row.name_bn}
                                                        </span>
                                                    ) : null}
                                                </td>
                                                <td className="px-3 py-2 break-words">
                                                    {row.category ?? '-'}
                                                </td>
                                                <td className="px-3 py-2 text-sm">
                                                    {row.duplicate_of
                                                        ? t(
                                                              'places.import.duplicateOf',
                                                              {
                                                                  name: row.duplicate_of,
                                                              },
                                                          )
                                                        : null}
                                                    {row.errors.length > 0 ? (
                                                        <ul className="list-disc ps-4 text-danger-fg">
                                                            {row.errors.map(
                                                                (message) => (
                                                                    <li
                                                                        key={
                                                                            message
                                                                        }
                                                                    >
                                                                        {
                                                                            message
                                                                        }
                                                                    </li>
                                                                ),
                                                            )}
                                                        </ul>
                                                    ) : null}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>

                        {preview.summary.ready > 0 ? (
                            <Card>
                                <CardBody>
                                    <form
                                        onSubmit={submitCommit}
                                        noValidate
                                        aria-busy={commit.processing}
                                        className="space-y-3"
                                    >
                                        <p className="text-base text-ink">
                                            {t('places.import.commitHint')}
                                        </p>
                                        <Checkbox
                                            label={t(
                                                'places.import.markVerified',
                                            )}
                                            checked={commit.data.mark_verified}
                                            onChange={(event) =>
                                                commit.setData(
                                                    'mark_verified',
                                                    event.target.checked,
                                                )
                                            }
                                        />
                                        {commit.data.mark_verified ? (
                                            <Checkbox
                                                label={t(
                                                    'places.import.confirmLicensed',
                                                )}
                                                invalid={Boolean(
                                                    commitErrors.confirm_licensed,
                                                )}
                                                checked={
                                                    commit.data.confirm_licensed
                                                }
                                                onChange={(event) =>
                                                    commit.setData(
                                                        'confirm_licensed',
                                                        event.target.checked,
                                                    )
                                                }
                                            />
                                        ) : null}
                                        {commitErrors.confirm_licensed ||
                                        commitErrors.token ? (
                                            <p
                                                role="alert"
                                                className="text-sm text-danger-fg"
                                            >
                                                {commitErrors.confirm_licensed ??
                                                    commitErrors.token}
                                            </p>
                                        ) : null}
                                        <Button
                                            type="submit"
                                            loading={commit.processing}
                                        >
                                            {t('places.import.commit', {
                                                count: formatNumber(
                                                    preview.summary.ready,
                                                    locale,
                                                ),
                                            })}
                                        </Button>
                                    </form>
                                </CardBody>
                            </Card>
                        ) : (
                            <Alert tone="warning">
                                {t('places.import.nothingReady')}
                            </Alert>
                        )}
                    </section>
                ) : null}
            </div>
        </>
    );
}

PlacesImport.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
