import { router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, CircleAlert, RotateCcw } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { PageTitle } from '@/components/PageTitle';
import { ErrorSummary } from '@/components/support/ErrorSummary';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card, CardBody } from '@/components/ui/Card';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Textarea } from '@/components/ui/Textarea';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { cn } from '@/lib/utils';
import { destroy, index, update } from '@/routes/admin/email-templates';
import type { PageProps } from '@/types/shared';

type EmailLocale = 'bn' | 'en';

type LocaleData = {
    subject: string;
    body: string;
    default_subject: string;
    default_body: string;
    sample: Record<string, string>;
};

type Props = PageProps<{
    type: string;
    category: string;
    placeholders: string[];
    customised: boolean;
    locales: Record<EmailLocale, LocaleData>;
    limits: { subject: number; body: number };
}>;

type FormData = {
    subject_bn: string;
    subject_en: string;
    body_bn: string;
    body_en: string;
};

const LOCALES: EmailLocale[] = ['bn', 'en'];

/** Same substitution the server does; unknown `{words}` stay as typed. */
function fill(text: string, values: Record<string, string>): string {
    return text.replace(/\{([a-z_]+)\}/g, (match, key: string) =>
        key in values ? values[key] : match,
    );
}

export default function EmailTemplateEdit() {
    const { type, locales } = usePage<Props>().props;

    // A save or reset returns fresh props: remount so the form starts from the stored text.
    return <TemplateEditor key={`${type}:${JSON.stringify(locales)}`} />;
}

function TemplateEditor() {
    const t = useT();
    const localize = useLocalizedUrl();
    const { type, category, placeholders, locales, limits } =
        usePage<Props>().props;
    const [active, setActive] = useState<EmailLocale>('bn');
    const [confirmReset, setConfirmReset] = useState(false);
    const [resetting, setResetting] = useState(false);

    const form = useForm<FormData>({
        subject_bn: locales.bn.subject,
        subject_en: locales.en.subject,
        body_bn: locales.bn.body,
        body_en: locales.en.body,
    });
    const errors = form.errors as Record<string, string>;

    const subjectKey = `subject_${active}` as const;
    const bodyKey = `body_${active}` as const;
    const data = locales[active];

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(localize(update.url(type)), { preserveScroll: true });
    };

    const doReset = () => {
        setResetting(true);
        router.delete(localize(destroy.url(type)), {
            preserveScroll: true,
            onFinish: () => {
                setResetting(false);
                setConfirmReset(false);
            },
        });
    };

    const insertPlaceholder = (key: string) => {
        const current = form.data[bodyKey];

        form.setData(
            bodyKey,
            `${current}${current === '' || current.endsWith(' ') || current.endsWith('\n') ? '' : ' '}{${key}}`,
        );
    };

    const copyDefault = () => {
        form.setData((previous) => ({
            ...previous,
            [subjectKey]: data.default_subject,
            [bodyKey]: data.default_body,
        }));
    };

    const previewSubject = fill(
        form.data[subjectKey].trim() === ''
            ? data.default_subject
            : form.data[subjectKey],
        data.sample,
    );
    const previewBody = (
        form.data[bodyKey].trim() === ''
            ? data.default_body
            : fill(form.data[bodyKey], data.sample)
    )
        .split(/\r?\n/)
        .filter((line) => line.trim() !== '');

    const tabHasError = (locale: EmailLocale) =>
        Boolean(errors[`subject_${locale}`] || errors[`body_${locale}`]);

    const errorFields: Record<string, { id: string; label: string }> = {};

    for (const locale of LOCALES) {
        errorFields[`subject_${locale}`] = {
            id: `email-subject-${locale}`,
            label: `${t('email.template.subject')} (${t(`email.template.tab.${locale}`)})`,
        };
        errorFields[`body_${locale}`] = {
            id: `email-body-${locale}`,
            label: `${t('email.template.body')} (${t(`email.template.tab.${locale}`)})`,
        };
    }

    const typeLabel = t(`email.type.${type}`);

    return (
        <>
            <PageTitle title={typeLabel} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center gap-2 text-base font-medium text-brand-800 hover:underline"
                >
                    <ArrowLeft aria-hidden="true" className="size-5" />
                    {t('email.template.back')}
                </AppLink>

                <h1 className="mt-2 text-2xl font-semibold text-ink sm:text-3xl">
                    {typeLabel}
                </h1>
                <p className="mt-2 flex flex-wrap items-center gap-2 text-base text-ink-muted">
                    {t('email.template.category')}:
                    <Badge tone="neutral">
                        {t(`email.category.${category}`)}
                    </Badge>
                </p>
                <p className="mt-1 max-w-prose text-sm text-ink-muted">
                    {category === 'mandatory'
                        ? t('email.template.mandatoryNote')
                        : t('email.template.optionalNote')}
                </p>

                <form
                    onSubmit={submit}
                    noValidate
                    aria-busy={form.processing}
                    className="mt-6 space-y-6"
                >
                    <ErrorSummary errors={errors} fields={errorFields} />

                    <Card as="section" aria-label={t('email.templates.title')}>
                        <CardBody className="space-y-5">
                            <div
                                role="tablist"
                                aria-label={t('email.template.languageTabs')}
                                className="flex flex-wrap gap-1 border-b border-line"
                            >
                                {LOCALES.map((locale) => (
                                    <button
                                        key={locale}
                                        type="button"
                                        role="tab"
                                        id={`email-tab-${locale}`}
                                        aria-selected={active === locale}
                                        aria-controls={`email-panel-${locale}`}
                                        onClick={() => setActive(locale)}
                                        className={cn(
                                            '-mb-px inline-flex min-h-11 items-center gap-2 border-b-2 px-4 text-base font-medium transition-colors',
                                            active === locale
                                                ? 'border-brand-600 text-brand-800'
                                                : 'border-transparent text-ink-muted hover:text-ink',
                                        )}
                                    >
                                        {t(`email.template.tab.${locale}`)}
                                        {tabHasError(locale) ? (
                                            <span className="inline-flex items-center gap-1 text-sm text-danger-fg">
                                                <CircleAlert
                                                    aria-hidden="true"
                                                    className="size-4"
                                                />
                                                {t('email.template.tabError')}
                                            </span>
                                        ) : null}
                                    </button>
                                ))}
                            </div>

                            {LOCALES.map((locale) => (
                                <div
                                    key={locale}
                                    role="tabpanel"
                                    id={`email-panel-${locale}`}
                                    aria-labelledby={`email-tab-${locale}`}
                                    hidden={active !== locale}
                                    className="space-y-5"
                                >
                                    <FormField
                                        id={`email-subject-${locale}`}
                                        label={t('email.template.subject')}
                                        helper={t(
                                            'email.template.subjectHelper',
                                        )}
                                        error={errors[`subject_${locale}`]}
                                    >
                                        <Input
                                            name={`subject_${locale}`}
                                            maxLength={limits.subject}
                                            lang={locale}
                                            placeholder={
                                                locales[locale].default_subject
                                            }
                                            value={
                                                form.data[
                                                    `subject_${locale}` as const
                                                ]
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    `subject_${locale}` as const,
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </FormField>

                                    <FormField
                                        id={`email-body-${locale}`}
                                        label={t('email.template.body')}
                                        helper={t('email.template.bodyHelper')}
                                        error={errors[`body_${locale}`]}
                                    >
                                        <Textarea
                                            name={`body_${locale}`}
                                            rows={7}
                                            maxLength={limits.body}
                                            lang={locale}
                                            placeholder={
                                                locales[locale].default_body
                                            }
                                            value={
                                                form.data[
                                                    `body_${locale}` as const
                                                ]
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    `body_${locale}` as const,
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </FormField>
                                </div>
                            ))}

                            <Button
                                type="button"
                                variant="ghost"
                                onClick={copyDefault}
                            >
                                {t('email.template.fillDefault')}
                            </Button>
                        </CardBody>
                    </Card>

                    <Card as="section" aria-labelledby="email-placeholders">
                        <CardBody className="space-y-3">
                            <h2
                                id="email-placeholders"
                                className="text-lg font-semibold text-ink"
                            >
                                {t('email.template.placeholdersTitle')}
                            </h2>
                            <p className="text-sm text-ink-muted">
                                {t('email.template.placeholdersHelp')}
                            </p>
                            <ul className="divide-y divide-line">
                                {placeholders.map((key) => (
                                    <li
                                        key={key}
                                        className="flex flex-col gap-1 py-2 sm:flex-row sm:items-center sm:gap-4"
                                    >
                                        <button
                                            type="button"
                                            onClick={() =>
                                                insertPlaceholder(key)
                                            }
                                            aria-label={t(
                                                'email.template.insert',
                                                { placeholder: `{${key}}` },
                                            )}
                                            className="inline-flex min-h-11 w-fit items-center rounded-pill border border-line-strong bg-surface px-4 font-mono text-sm text-ink hover:border-ink-subtle hover:bg-surface-sunken"
                                        >
                                            {`{${key}}`}
                                        </button>
                                        <span className="text-base text-ink">
                                            {t(`email.placeholder.${key}`)}
                                        </span>
                                        <span className="min-w-0 text-sm break-words text-ink-muted sm:ml-auto">
                                            {t('email.template.sample')}:{' '}
                                            {data.sample[key] || '-'}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </CardBody>
                    </Card>

                    <Card as="section" aria-labelledby="email-preview">
                        <CardBody className="space-y-3">
                            <h2
                                id="email-preview"
                                className="text-lg font-semibold text-ink"
                            >
                                {t('email.template.previewTitle')} (
                                {t(`email.template.tab.${active}`)})
                            </h2>
                            <Alert tone="info">
                                {t('email.template.previewNote')}
                            </Alert>
                            <div
                                lang={active}
                                className="space-y-3 rounded-card border border-line bg-surface-sunken p-4"
                            >
                                <p className="text-base font-semibold break-words text-ink">
                                    <span className="font-normal text-ink-muted">
                                        {t('email.template.previewSubject')}:
                                    </span>{' '}
                                    {previewSubject ||
                                        t('email.template.previewEmpty')}
                                </p>
                                {previewBody.length > 0 ? (
                                    previewBody.map((line, position) => (
                                        <p
                                            key={`${position}-${line}`}
                                            className="text-base break-words text-ink"
                                        >
                                            {line}
                                        </p>
                                    ))
                                ) : (
                                    <p className="text-base text-ink-muted">
                                        {t('email.template.previewEmpty')}
                                    </p>
                                )}
                            </div>
                        </CardBody>
                    </Card>

                    <div className="flex flex-wrap items-center gap-3">
                        <Button type="submit" loading={form.processing}>
                            {form.processing
                                ? t('email.template.saving')
                                : t('email.template.save')}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setConfirmReset(true)}
                            leadingIcon={
                                <RotateCcw
                                    aria-hidden="true"
                                    className="size-5"
                                />
                            }
                        >
                            {t('email.template.reset')}
                        </Button>
                    </div>
                </form>
            </div>

            <ConfirmDialog
                open={confirmReset}
                onClose={() => setConfirmReset(false)}
                onConfirm={doReset}
                title={t('email.template.resetTitle')}
                description={t('email.template.resetBody')}
                confirmLabel={t('email.template.resetConfirm')}
                destructive
                loading={resetting}
            />
        </>
    );
}

EmailTemplateEdit.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
