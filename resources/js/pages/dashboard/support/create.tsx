import { useForm, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { PageTitle } from '@/components/PageTitle';
import { ErrorSummary } from '@/components/support/ErrorSummary';
import { FileField } from '@/components/support/FileField';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { Card, CardBody } from '@/components/ui/Card';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Select } from '@/components/ui/Select';
import { Textarea } from '@/components/ui/Textarea';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits, toLatinDigits } from '@/lib/format';
import { DashboardLayout } from '@/layouts';
import { index, store } from '@/routes/support';
import type { PageProps } from '@/types/shared';
import type { TicketCategory } from '@/types/support';

type Props = PageProps<{
    categories: TicketCategory[];
    property: { id: number; title: string } | null;
    limits: {
        subject_max: number;
        description_max: number;
        attachment_max_kb: number;
        attachment_max_count: number;
    };
    open_count: number;
    max_open: number;
}>;

const ids = {
    category: 'ticket-category',
    subject: 'ticket-subject',
    description: 'ticket-description',
    property_id: 'ticket-property',
    attachments: 'ticket-attachments',
} as const;

export default function SupportCreate() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const { categories, property, limits, open_count, max_open } =
        usePage<Props>().props;
    const atLimit = open_count >= max_open;

    const form = useForm<{
        category: TicketCategory | '';
        subject: string;
        description: string;
        property_id: string;
        attachments: File[];
    }>({
        category: '',
        subject: '',
        description: '',
        property_id: property ? String(property.id) : '',
        attachments: [],
    });

    const errors = form.errors as Record<string, string>;
    const attachmentError =
        errors.attachments ??
        Object.entries(errors).find(([key]) =>
            key.startsWith('attachments.'),
        )?.[1];

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            property_id: toLatinDigits(data.property_id.trim()),
        }));
        form.post(localize(store.url()), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <>
            <PageTitle title={t('support.create.title')} />
            <div className="mx-auto max-w-3xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center gap-1.5 text-base font-medium text-brand-700 underline-offset-4 hover:underline"
                >
                    <ArrowLeft aria-hidden="true" className="size-4" />
                    {t('support.back')}
                </AppLink>

                <h1 className="mt-2 text-2xl font-semibold text-ink sm:text-3xl">
                    {t('support.create.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('support.create.subtitle')}
                </p>

                {atLimit ? (
                    <Alert tone="warning" className="mt-4">
                        {t('support.list.limit', { max: max_open })}
                    </Alert>
                ) : null}

                <Card className="mt-6">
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
                                    category: {
                                        id: ids.category,
                                        label: t('support.create.category'),
                                    },
                                    subject: {
                                        id: ids.subject,
                                        label: t('support.create.subject'),
                                    },
                                    description: {
                                        id: ids.description,
                                        label: t('support.create.description'),
                                    },
                                    property_id: {
                                        id: ids.property_id,
                                        label: t('support.create.property'),
                                    },
                                    attachments: {
                                        id: ids.attachments,
                                        label: t('support.attachments'),
                                    },
                                }}
                            />

                            <FormField
                                id={ids.category}
                                label={t('support.create.category')}
                                required
                                error={errors.category}
                            >
                                <Select
                                    name="category"
                                    value={form.data.category}
                                    onChange={(event) =>
                                        form.setData(
                                            'category',
                                            event.target.value as
                                                | TicketCategory
                                                | '',
                                        )
                                    }
                                >
                                    <option value="">
                                        {t(
                                            'support.create.categoryPlaceholder',
                                        )}
                                    </option>
                                    {categories.map((category) => (
                                        <option key={category} value={category}>
                                            {t(`support.category.${category}`)}
                                        </option>
                                    ))}
                                </Select>
                            </FormField>

                            <FormField
                                id={ids.subject}
                                label={t('support.create.subject')}
                                required
                                error={errors.subject}
                            >
                                <Input
                                    name="subject"
                                    maxLength={limits.subject_max}
                                    value={form.data.subject}
                                    onChange={(event) =>
                                        form.setData(
                                            'subject',
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>

                            <FormField
                                id={ids.description}
                                label={t('support.create.description')}
                                required
                                helper={t('support.create.descriptionHelper', {
                                    count: Math.max(
                                        0,
                                        limits.description_max -
                                            form.data.description.length,
                                    ),
                                })}
                                error={errors.description}
                            >
                                <Textarea
                                    name="description"
                                    rows={7}
                                    maxLength={limits.description_max}
                                    value={form.data.description}
                                    onChange={(event) =>
                                        form.setData(
                                            'description',
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>

                            <FormField
                                id={ids.property_id}
                                label={t('support.create.property')}
                                optional
                                helper={
                                    property
                                        ? t('support.create.propertyChosen', {
                                              title: property.title,
                                          })
                                        : t('support.create.propertyHelper')
                                }
                                error={errors.property_id}
                            >
                                <Input
                                    name="property_id"
                                    inputMode="numeric"
                                    autoComplete="off"
                                    maxLength={12}
                                    value={localizeDigits(
                                        form.data.property_id,
                                        locale,
                                    )}
                                    onChange={(event) =>
                                        form.setData(
                                            'property_id',
                                            toLatinDigits(
                                                event.target.value,
                                            ).replace(/\D/g, ''),
                                        )
                                    }
                                />
                            </FormField>

                            <FileField
                                id={ids.attachments}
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
                                    size="lg"
                                    loading={form.processing}
                                    disabled={atLimit}
                                >
                                    {form.processing
                                        ? t('support.create.sending')
                                        : t('support.create.submit')}
                                </Button>
                                <ButtonLink
                                    href={index.url()}
                                    variant="outline"
                                    size="lg"
                                >
                                    {t('common.cancel')}
                                </ButtonLink>
                            </div>
                        </form>
                    </CardBody>
                </Card>
            </div>
        </>
    );
}

SupportCreate.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
