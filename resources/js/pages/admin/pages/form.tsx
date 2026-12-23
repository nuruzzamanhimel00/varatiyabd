import { router, useForm, usePage } from '@inertiajs/react';
import { Eye, ExternalLink, RotateCcw, Trash2, Upload } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ChangeEvent, FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { CmsStateBadge } from '@/components/cms/CmsStateBadge';
import { ContentEditor } from '@/components/cms/ContentEditor';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { PageTitle } from '@/components/PageTitle';
import { ErrorSummary } from '@/components/support/ErrorSummary';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { Card, CardBody } from '@/components/ui/Card';
import { Checkbox } from '@/components/ui/Checkbox';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { FieldGroup, FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Radio } from '@/components/ui/Radio';
import { Textarea } from '@/components/ui/Textarea';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { fromEditorContent, toEditorContent } from '@/lib/cms';
import type { EditorContent } from '@/lib/cms';
import { cn } from '@/lib/utils';
import { AdminLayout } from '@/layouts';
import {
    destroy,
    index,
    preview,
    publish,
    store,
    unpublish,
    update,
} from '@/routes/admin/pages';
import {
    destroy as destroyImage,
    store as storeImage,
} from '@/routes/admin/pages/image';
import type { CmsDefaultText, CmsPageForm, CmsPublication } from '@/types/cms';
import type { Locale, PageProps } from '@/types/shared';

type Props = PageProps<{
    page: CmsPageForm;
    defaults: { bn: CmsDefaultText; en: CmsDefaultText } | null;
    is_new: boolean;
    reserved_slugs: string[];
}>;

type FormData = {
    kind: string;
    slug: string;
    publication: CmsPublication;
    published_at: string;
    title_bn: string;
    title_en: string;
    lead_bn: string;
    lead_en: string;
    content_bn: EditorContent;
    content_en: EditorContent;
    seo_title_bn: string;
    seo_title_en: string;
    seo_description_bn: string;
    seo_description_en: string;
    show_in_footer: boolean;
    sort_order: string;
    is_legal_draft: boolean;
};

const LOCALES: Locale[] = ['bn', 'en'];

/** Form error key -> id of the control it belongs to. */
function controlId(key: string): string {
    const nested = key.match(/^content_(bn|en)\.(sections|faqs)\.(\d+)\.(\w+)/);

    if (nested) {
        const [, locale, kind, position, field] = nested;

        return `cms-${locale}-${kind === 'faqs' ? 'faq' : 'section'}-${position}-${field}`;
    }

    return `cms-${key.replace(/_/g, '-')}`;
}

export default function CmsPageFormPage() {
    const { page } = usePage<Props>().props;

    // A fresh form per saved state: a save returns new props, which remounts it with clean values.
    return (
        <CmsPageEditor key={`${page.id ?? 'new'}:${page.updated_at ?? ''}`} />
    );
}

function CmsPageEditor() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const { page, defaults, is_new: isNew } = usePage<Props>().props;
    const isBuiltin = page.kind === 'static';
    const [activeLocale, setActiveLocale] = useState<Locale>(locale);
    const [confirmDelete, setConfirmDelete] = useState(false);
    const [busy, setBusy] = useState(false);

    const form = useForm<FormData>({
        kind: page.kind,
        slug: page.slug,
        publication: page.publication,
        published_at: page.published_at,
        title_bn: page.title_bn,
        title_en: page.title_en,
        lead_bn: page.lead_bn,
        lead_en: page.lead_en,
        content_bn: toEditorContent(page.content_bn),
        content_en: toEditorContent(page.content_en),
        seo_title_bn: page.seo_title_bn,
        seo_title_en: page.seo_title_en,
        seo_description_bn: page.seo_description_bn,
        seo_description_en: page.seo_description_en,
        show_in_footer: page.show_in_footer,
        sort_order: String(page.sort_order),
        is_legal_draft: page.is_legal_draft,
    });

    const errors = form.errors as Record<string, string>;
    const errorKeys = Object.keys(errors).join('|');

    // Jump to the language that has the first error so the message is visible.
    useEffect(() => {
        const first = Object.keys(errors).find((key) =>
            /(_bn|_en)(\.|$)/.test(key),
        );
        const target = first?.match(/_(bn|en)(\.|$)/)?.[1] as
            | Locale
            | undefined;

        if (target) {
            setActiveLocale(target);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [errorKeys]);

    const set = <K extends keyof FormData>(key: K, value: FormData[K]) => {
        form.setData((data) => ({ ...data, [key]: value }));
        form.clearErrors(key as never);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            content_bn: fromEditorContent(data.content_bn),
            content_en: fromEditorContent(data.content_en),
            published_at:
                data.publication === 'scheduled' ? data.published_at : null,
            sort_order: data.sort_order === '' ? 0 : Number(data.sort_order),
            ...(isNew ? {} : { kind: undefined, slug: undefined }),
        }));

        if (isNew) {
            form.post(localize(store.url()));
        } else {
            form.put(localize(update.url(page.id as number)), {
                preserveScroll: true,
            });
        }
    };

    const loadDefaults = (target: Locale) => {
        if (!defaults || !window.confirm(t('cms.form.loadDefaultsConfirm'))) {
            return;
        }

        const text = defaults[target];

        form.setData((data) => ({
            ...data,
            [`title_${target}`]: text.title,
            [`lead_${target}`]: text.lead,
            [`seo_description_${target}`]: text.description,
            [`content_${target}`]: toEditorContent(text.content),
        }));
    };

    const patch = (url: string) => {
        setBusy(true);
        router.patch(
            url,
            {},
            { preserveScroll: true, onFinish: () => setBusy(false) },
        );
    };

    const remove = () => {
        setBusy(true);
        router.delete(localize(destroy.url(page.id as number)), {
            onFinish: () => setBusy(false),
        });
    };

    const errorFields = Object.fromEntries(
        Object.keys(errors).map((key) => [
            key,
            { id: controlId(key), label: key },
        ]),
    );

    const pageName =
        (locale === 'en' ? form.data.title_en : form.data.title_bn) ||
        form.data.title_bn ||
        page.slug;
    const heading = isNew
        ? isBuiltin
            ? t('cms.form.customiseTitle', { name: pageName })
            : t('cms.form.newTitle')
        : t('cms.form.editTitle', { name: pageName });

    return (
        <>
            <PageTitle title={heading} />
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center text-base text-brand-700 underline-offset-4 hover:underline"
                >
                    {t('cms.form.back')}
                </AppLink>

                <div className="mt-2 flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                        <h1 className="text-2xl font-semibold break-words text-ink sm:text-3xl">
                            {heading}
                        </h1>
                        <p className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-muted">
                            {!isNew ? (
                                <CmsStateBadge state={page.state} />
                            ) : null}
                            <span>
                                {isBuiltin
                                    ? t('cms.kind.static')
                                    : t('cms.kind.custom')}
                            </span>
                            {page.public_url ? (
                                <span dir="ltr" className="break-all">
                                    {page.public_url}
                                </span>
                            ) : null}
                        </p>
                    </div>

                    {!isNew ? (
                        <div className="flex flex-wrap items-center gap-2">
                            <a
                                href={localize(preview.url(page.id as number))}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex min-h-11 items-center gap-2 rounded-pill border border-line-strong bg-surface px-4 text-sm font-semibold text-ink hover:bg-surface-sunken"
                            >
                                <Eye aria-hidden="true" className="size-4" />
                                {t('cms.form.preview')}
                            </a>
                            {page.state === 'live' && page.public_url ? (
                                <a
                                    href={page.public_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex min-h-11 items-center gap-2 rounded-pill border border-line-strong bg-surface px-4 text-sm font-semibold text-ink hover:bg-surface-sunken"
                                >
                                    <ExternalLink
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                    {t('cms.viewLive')}
                                </a>
                            ) : null}
                        </div>
                    ) : null}
                </div>

                {isNew && isBuiltin ? (
                    <Alert tone="info" className="mt-4">
                        {t('cms.form.prefilled')}
                    </Alert>
                ) : null}

                {!isNew && isBuiltin ? (
                    <Alert tone="info" className="mt-4">
                        {t('cms.form.builtinNote')}
                    </Alert>
                ) : null}

                <form
                    onSubmit={submit}
                    noValidate
                    aria-busy={form.processing}
                    className="mt-6 space-y-6"
                >
                    <ErrorSummary errors={errors} fields={errorFields} />

                    {isNew && !isBuiltin ? (
                        <Card as="section" aria-labelledby="cms-address-title">
                            <CardBody className="space-y-4">
                                <h2
                                    id="cms-address-title"
                                    className="text-xl font-semibold text-ink"
                                >
                                    {t('cms.form.addressTitle')}
                                </h2>
                                <FormField
                                    id="cms-slug"
                                    label={t('cms.form.slug')}
                                    helper={t('cms.form.slugHint', {
                                        slug: form.data.slug || 'our-team',
                                    })}
                                    error={errors.slug}
                                    required
                                >
                                    <Input
                                        dir="ltr"
                                        autoCapitalize="none"
                                        autoCorrect="off"
                                        spellCheck={false}
                                        maxLength={80}
                                        value={form.data.slug}
                                        onChange={(event) =>
                                            set(
                                                'slug',
                                                event.target.value
                                                    .toLowerCase()
                                                    .replace(
                                                        /[^a-z0-9-]/g,
                                                        '-',
                                                    ),
                                            )
                                        }
                                    />
                                </FormField>
                            </CardBody>
                        </Card>
                    ) : null}

                    <Card as="section" aria-labelledby="cms-text-title">
                        <CardBody>
                            <h2
                                id="cms-text-title"
                                className="text-xl font-semibold text-ink"
                            >
                                {t('cms.form.textTitle')}
                            </h2>

                            <div
                                role="tablist"
                                aria-label={t('cms.form.languages')}
                                className="mt-4 flex gap-1 border-b border-line"
                            >
                                {LOCALES.map((code) => {
                                    const selected = activeLocale === code;
                                    const hasError = Object.keys(errors).some(
                                        (key) => key.includes(`_${code}`),
                                    );

                                    return (
                                        <button
                                            key={code}
                                            type="button"
                                            role="tab"
                                            id={`cms-tab-${code}`}
                                            aria-selected={selected}
                                            aria-controls={`cms-panel-${code}`}
                                            tabIndex={selected ? 0 : -1}
                                            onClick={() =>
                                                setActiveLocale(code)
                                            }
                                            className={cn(
                                                '-mb-px inline-flex min-h-11 items-center gap-2 border-b-2 px-4 text-base font-medium transition-colors',
                                                selected
                                                    ? 'border-brand-600 text-brand-800'
                                                    : 'border-transparent text-ink-muted hover:text-ink',
                                            )}
                                        >
                                            {t(`cms.locale.${code}`)}
                                            {hasError ? (
                                                <span className="rounded-pill bg-danger-bg px-2 text-sm text-danger-fg">
                                                    {t('cms.form.hasErrors')}
                                                </span>
                                            ) : null}
                                        </button>
                                    );
                                })}
                            </div>

                            {LOCALES.map((code) => (
                                <div
                                    key={code}
                                    role="tabpanel"
                                    id={`cms-panel-${code}`}
                                    aria-labelledby={`cms-tab-${code}`}
                                    hidden={activeLocale !== code}
                                    lang={code}
                                    className="space-y-6 pt-6"
                                >
                                    {code === 'en' ? (
                                        <p className="text-sm text-ink-muted">
                                            {t('cms.form.englishFallback')}
                                        </p>
                                    ) : null}

                                    {defaults ? (
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            leadingIcon={
                                                <RotateCcw
                                                    aria-hidden="true"
                                                    className="size-4"
                                                />
                                            }
                                            onClick={() => loadDefaults(code)}
                                        >
                                            {t('cms.form.loadDefaults')}
                                        </Button>
                                    ) : null}

                                    <FormField
                                        id={`cms-title-${code}`}
                                        label={t('cms.form.title')}
                                        error={errors[`title_${code}`]}
                                        required={code === 'bn'}
                                        optional={code !== 'bn'}
                                    >
                                        <Input
                                            maxLength={190}
                                            value={form.data[`title_${code}`]}
                                            onChange={(event) =>
                                                set(
                                                    `title_${code}`,
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </FormField>

                                    <FormField
                                        id={`cms-lead-${code}`}
                                        label={t('cms.form.lead')}
                                        helper={t('cms.form.leadHint')}
                                        error={errors[`lead_${code}`]}
                                        optional
                                    >
                                        <Textarea
                                            rows={3}
                                            value={form.data[`lead_${code}`]}
                                            onChange={(event) =>
                                                set(
                                                    `lead_${code}`,
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </FormField>

                                    <ContentEditor
                                        idPrefix={`cms-${code}`}
                                        errorPrefix={`content_${code}`}
                                        value={form.data[`content_${code}`]}
                                        errors={errors}
                                        disabled={form.processing}
                                        onChange={(value) =>
                                            set(`content_${code}`, value)
                                        }
                                    />

                                    <fieldset className="space-y-4 rounded-card border border-line p-4">
                                        <legend className="px-1 text-base font-semibold text-ink">
                                            {t('cms.form.seoTitle')}
                                        </legend>
                                        <p className="text-sm text-ink-muted">
                                            {t('cms.form.seoHint')}
                                        </p>
                                        <FormField
                                            id={`cms-seo-title-${code}`}
                                            label={t('cms.form.seoPageTitle')}
                                            error={errors[`seo_title_${code}`]}
                                            optional
                                        >
                                            <Input
                                                maxLength={190}
                                                value={
                                                    form.data[
                                                        `seo_title_${code}`
                                                    ]
                                                }
                                                onChange={(event) =>
                                                    set(
                                                        `seo_title_${code}`,
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                        <FormField
                                            id={`cms-seo-description-${code}`}
                                            label={t('cms.form.seoDescription')}
                                            helper={t(
                                                'cms.form.seoDescriptionHint',
                                            )}
                                            error={
                                                errors[
                                                    `seo_description_${code}`
                                                ]
                                            }
                                            optional
                                        >
                                            <Textarea
                                                rows={3}
                                                maxLength={320}
                                                value={
                                                    form.data[
                                                        `seo_description_${code}`
                                                    ]
                                                }
                                                onChange={(event) =>
                                                    set(
                                                        `seo_description_${code}`,
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                    </fieldset>
                                </div>
                            ))}
                        </CardBody>
                    </Card>

                    <Card as="section" aria-labelledby="cms-publish-title">
                        <CardBody className="space-y-4">
                            <h2
                                id="cms-publish-title"
                                className="text-xl font-semibold text-ink"
                            >
                                {t('cms.form.publishTitle')}
                            </h2>
                            <FieldGroup
                                legend={t('cms.form.publication')}
                                error={errors.publication}
                            >
                                {(
                                    ['draft', 'published', 'scheduled'] as const
                                ).map((option) => (
                                    <Radio
                                        key={option}
                                        name="publication"
                                        value={option}
                                        checked={
                                            form.data.publication === option
                                        }
                                        onChange={() =>
                                            set('publication', option)
                                        }
                                        label={t(`cms.publication.${option}`)}
                                        description={t(
                                            `cms.publication.${option}Hint`,
                                        )}
                                    />
                                ))}
                            </FieldGroup>

                            {form.data.publication === 'scheduled' ? (
                                <FormField
                                    id="cms-published-at"
                                    label={t('cms.form.publishAt')}
                                    helper={t('cms.form.publishAtHint')}
                                    error={errors.published_at}
                                    required
                                >
                                    <Input
                                        type="datetime-local"
                                        value={form.data.published_at}
                                        onChange={(event) =>
                                            set(
                                                'published_at',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                            ) : null}

                            {isBuiltin ? (
                                <Checkbox
                                    checked={form.data.is_legal_draft}
                                    onChange={(event) =>
                                        set(
                                            'is_legal_draft',
                                            event.target.checked,
                                        )
                                    }
                                    label={t('cms.form.legalDraft')}
                                    description={t('cms.form.legalDraftHint')}
                                />
                            ) : (
                                <>
                                    <Checkbox
                                        checked={form.data.show_in_footer}
                                        onChange={(event) =>
                                            set(
                                                'show_in_footer',
                                                event.target.checked,
                                            )
                                        }
                                        label={t('cms.form.showInFooter')}
                                        description={t(
                                            'cms.form.showInFooterHint',
                                        )}
                                    />
                                    {form.data.show_in_footer ? (
                                        <FormField
                                            id="cms-sort-order"
                                            label={t('cms.form.sortOrder')}
                                            helper={t('cms.form.sortOrderHint')}
                                            error={errors.sort_order}
                                            optional
                                        >
                                            <Input
                                                type="number"
                                                inputMode="numeric"
                                                min={0}
                                                max={9999}
                                                value={form.data.sort_order}
                                                onChange={(event) =>
                                                    set(
                                                        'sort_order',
                                                        event.target.value,
                                                    )
                                                }
                                                className="max-w-32"
                                            />
                                        </FormField>
                                    ) : null}
                                    <Checkbox
                                        checked={form.data.is_legal_draft}
                                        onChange={(event) =>
                                            set(
                                                'is_legal_draft',
                                                event.target.checked,
                                            )
                                        }
                                        label={t('cms.form.legalDraft')}
                                        description={t(
                                            'cms.form.legalDraftHint',
                                        )}
                                    />
                                </>
                            )}
                        </CardBody>
                    </Card>

                    <div className="sticky bottom-0 z-20 -mx-4 border-t border-line bg-surface px-4 py-3 sm:mx-0 sm:rounded-card sm:border">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <p
                                role="status"
                                className={cn(
                                    'text-sm',
                                    form.isDirty
                                        ? 'font-medium text-warning-fg'
                                        : 'text-ink-muted',
                                )}
                            >
                                {form.isDirty
                                    ? t('cms.form.unsaved')
                                    : t('cms.form.noChanges')}
                            </p>
                            <Button
                                type="submit"
                                loading={form.processing}
                                disabled={!isNew && !form.isDirty}
                            >
                                {form.processing
                                    ? t('common.saving')
                                    : isNew
                                      ? t('cms.form.create')
                                      : t('common.save')}
                            </Button>
                        </div>
                    </div>
                </form>

                {!isNew ? (
                    <div className="mt-8 space-y-6">
                        <ImageCard page={page} />

                        <Card as="section" aria-labelledby="cms-actions-title">
                            <CardBody className="space-y-4">
                                <h2
                                    id="cms-actions-title"
                                    className="text-xl font-semibold text-ink"
                                >
                                    {t('cms.form.actionsTitle')}
                                </h2>
                                {form.isDirty ? (
                                    <p className="text-sm text-ink-muted">
                                        {t('cms.form.saveFirst')}
                                    </p>
                                ) : null}
                                <div className="flex flex-wrap gap-3">
                                    {page.state !== 'live' ? (
                                        <Button
                                            variant="secondary"
                                            loading={busy}
                                            disabled={form.isDirty}
                                            onClick={() =>
                                                patch(
                                                    localize(
                                                        publish.url(
                                                            page.id as number,
                                                        ),
                                                    ),
                                                )
                                            }
                                        >
                                            {t('cms.form.publishNow')}
                                        </Button>
                                    ) : null}
                                    {page.state !== 'draft' ? (
                                        <Button
                                            variant="outline"
                                            loading={busy}
                                            disabled={form.isDirty}
                                            onClick={() =>
                                                patch(
                                                    localize(
                                                        unpublish.url(
                                                            page.id as number,
                                                        ),
                                                    ),
                                                )
                                            }
                                        >
                                            {t('cms.form.unpublish')}
                                        </Button>
                                    ) : null}
                                    <Button
                                        variant="danger"
                                        leadingIcon={
                                            <Trash2
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                        }
                                        onClick={() => setConfirmDelete(true)}
                                    >
                                        {isBuiltin
                                            ? t('cms.form.resetDefault')
                                            : t('common.delete')}
                                    </Button>
                                </div>
                                {page.updated_at ? (
                                    <p className="text-sm text-ink-muted">
                                        {t('cms.form.lastSaved', {
                                            by: page.updated_by ?? '-',
                                        })}
                                    </p>
                                ) : null}
                            </CardBody>
                        </Card>
                    </div>
                ) : null}
            </div>

            <ConfirmDialog
                open={confirmDelete}
                onClose={() => setConfirmDelete(false)}
                onConfirm={remove}
                destructive
                loading={busy}
                title={
                    isBuiltin
                        ? t('cms.form.resetConfirmTitle', { name: pageName })
                        : t('cms.form.deleteConfirmTitle', { name: pageName })
                }
                description={
                    isBuiltin
                        ? t('cms.form.resetConfirmBody')
                        : t('cms.form.deleteConfirmBody')
                }
                confirmLabel={
                    isBuiltin ? t('cms.form.resetDefault') : t('common.delete')
                }
            />
        </>
    );
}

/** Optional social-sharing image: a separate small upload form (own endpoint, own errors). */
function ImageCard({ page }: { page: CmsPageForm }) {
    const t = useT();
    const localize = useLocalizedUrl();
    const form = useForm<{ og_image: File | null }>({ og_image: null });

    const choose = (event: ChangeEvent<HTMLInputElement>) => {
        form.setData('og_image', event.target.files?.[0] ?? null);
        form.clearErrors();
    };

    const upload = (event: FormEvent) => {
        event.preventDefault();
        form.post(localize(storeImage.url(page.id as number)), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <Card as="section" aria-labelledby="cms-image-title">
            <CardBody className="space-y-4">
                <h2
                    id="cms-image-title"
                    className="text-xl font-semibold text-ink"
                >
                    {t('cms.image.title')}
                </h2>
                <p className="text-sm text-ink-muted">{t('cms.image.hint')}</p>

                {page.og_image_url ? (
                    <img
                        src={page.og_image_url}
                        alt=""
                        width={1200}
                        height={630}
                        loading="lazy"
                        className="aspect-[1200/630] w-full max-w-md rounded-card border border-line object-cover"
                    />
                ) : (
                    <p className="text-sm text-ink-muted">
                        {t('cms.image.none')}
                    </p>
                )}

                <form onSubmit={upload} className="space-y-3">
                    <FormField
                        id="cms-og-image"
                        label={t('cms.image.choose')}
                        error={form.errors.og_image}
                    >
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={choose}
                            className="block min-h-11 w-full text-base text-ink file:me-3 file:min-h-11 file:cursor-pointer file:rounded-pill file:border-0 file:bg-brand-100 file:px-4 file:font-semibold file:text-brand-800"
                        />
                    </FormField>
                    <div className="flex flex-wrap gap-3">
                        <Button
                            type="submit"
                            variant="secondary"
                            loading={form.processing}
                            disabled={form.data.og_image === null}
                            leadingIcon={
                                <Upload aria-hidden="true" className="size-5" />
                            }
                        >
                            {t('cms.image.upload')}
                        </Button>
                        {page.og_image_url ? (
                            <Button
                                variant="outline"
                                onClick={() =>
                                    router.delete(
                                        localize(
                                            destroyImage.url(page.id as number),
                                        ),
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                {t('cms.image.remove')}
                            </Button>
                        ) : null}
                    </div>
                </form>
            </CardBody>
        </Card>
    );
}

CmsPageFormPage.layout = (node: ReactNode) => <AdminLayout>{node}</AdminLayout>;
