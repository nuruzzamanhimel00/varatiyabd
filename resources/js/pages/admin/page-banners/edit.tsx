import { router, useForm, usePage } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { Scene } from '@/components/art/scenes';
import {
    BilingualField,
    homeFieldId,
} from '@/components/cms/home/BilingualField';
import { PictureField } from '@/components/cms/home/PictureField';
import type { Picture } from '@/components/cms/home/PictureField';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { PageTitle } from '@/components/PageTitle';
import { ErrorSummary } from '@/components/support/ErrorSummary';
import {
    Button,
    Card,
    CardBody,
    Checkbox,
    ConfirmDialog,
    FieldGroup,
} from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { adminNav } from '@/lib/nav';
import { cn } from '@/lib/utils';
import { index, reset, update } from '@/routes/admin/page-banners';
import type { BannerForm } from '@/types/banner';
import type { Bilingual } from '@/types/home';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{ item: BannerForm; arts: string[] }>;

type FormData = {
    visible: boolean;
    art: string;
    title: Bilingual | null;
    subtitle: Bilingual | null;
    picture: Picture;
};

export default function PageBannerPage() {
    const { item } = usePage<Props>().props;
    const [saves, setSaves] = useState(0);

    // Start again from the stored values after every save or reset.
    return (
        <BannerEditor
            key={`${item.key}:${saves}`}
            onSaved={() => setSaves((count) => count + 1)}
        />
    );
}

function BannerEditor({ onSaved }: { onSaved: () => void }) {
    const t = useT();
    const localize = useLocalizedUrl();
    const { item, arts } = usePage<Props>().props;
    const [confirmReset, setConfirmReset] = useState(false);
    const [resetting, setResetting] = useState(false);
    const landing = item.key === 'category' || item.key === 'location';

    const form = useForm<FormData>({
        visible: item.visible,
        art: item.art,
        title: item.title,
        subtitle: item.subtitle,
        // The stored name stays on the server; the form only says "keep it".
        picture: {
            image: item.image_url ? 'kept' : null,
            file: null,
            preview: item.image_url,
        },
    });
    const { data } = form;
    const errors = form.errors as Record<string, string>;

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.transform(({ picture, title, subtitle, visible, art }) => ({
            visible: visible ? 1 : 0,
            art,
            ...(title && subtitle ? { title, subtitle } : {}),
            ...(picture.file
                ? { file: picture.file }
                : { keep_image: picture.image ? 1 : 0 }),
        }));
        form.post(localize(update.url(item.key)), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: onSaved,
        });
    };

    const restore = () => {
        router.delete(localize(reset.url(item.key)), {
            preserveScroll: true,
            onStart: () => setResetting(true),
            onSuccess: onSaved,
            onFinish: () => {
                setResetting(false);
                setConfirmReset(false);
            },
        });
    };

    const errorFields = Object.fromEntries(
        Object.keys(errors).map((key) => [
            key,
            { id: homeFieldId(key), label: key },
        ]),
    );

    return (
        <>
            <PageTitle title={item.name} />
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center text-base text-brand-700 underline-offset-4 hover:underline"
                >
                    {t('banners.back')}
                </AppLink>
                <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                        {item.name}
                    </h1>
                    {item.url ? (
                        <AppLink
                            href={item.url}
                            className="inline-flex min-h-11 items-center gap-2 text-base font-semibold text-brand-700 underline-offset-4 hover:underline"
                        >
                            <ExternalLink
                                aria-hidden="true"
                                className="size-4"
                            />
                            {t('banners.view')}
                        </AppLink>
                    ) : null}
                </div>

                <form
                    onSubmit={submit}
                    noValidate
                    aria-busy={form.processing}
                    className="mt-6 space-y-6"
                >
                    <ErrorSummary errors={errors} fields={errorFields} />

                    <Card>
                        <CardBody className="space-y-4">
                            {data.title && data.subtitle ? (
                                <>
                                    <p className="text-base text-ink-muted">
                                        {t('home.admin.textHint')}
                                    </p>
                                    <BilingualField
                                        name="title"
                                        label={t('home.admin.heading')}
                                        value={data.title}
                                        errors={errors}
                                        maxLength={120}
                                        required
                                        onChange={(value) =>
                                            form.setData('title', value)
                                        }
                                    />
                                    <BilingualField
                                        name="subtitle"
                                        label={t('home.admin.subtitle')}
                                        value={data.subtitle}
                                        errors={errors}
                                        maxLength={320}
                                        multiline
                                        onChange={(value) =>
                                            form.setData('subtitle', value)
                                        }
                                    />
                                </>
                            ) : (
                                <p className="text-base text-ink">
                                    {t(
                                        landing
                                            ? 'banners.textAuto'
                                            : 'banners.textElsewhere',
                                    )}{' '}
                                    {landing ? null : (
                                        <AppLink
                                            href={adminNav.pages}
                                            className="font-semibold text-brand-700 underline underline-offset-4"
                                        >
                                            {t('nav.admin.pages')}
                                        </AppLink>
                                    )}
                                </p>
                            )}
                            <Checkbox
                                checked={data.visible}
                                onChange={(event) =>
                                    form.setData(
                                        'visible',
                                        event.target.checked,
                                    )
                                }
                                label={t('banners.visible')}
                                description={t('banners.visibleHint')}
                            />
                        </CardBody>
                    </Card>

                    <Card>
                        <CardBody className="space-y-6">
                            <FieldGroup
                                legend={t('banners.art')}
                                error={errors.art}
                            >
                                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                    {arts.map((art) => (
                                        <label
                                            key={art}
                                            className={cn(
                                                'cursor-pointer rounded-card border-2 bg-surface p-2 text-center text-base text-ink has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600',
                                                data.art === art
                                                    ? 'border-brand-600 font-semibold'
                                                    : 'border-line hover:border-line-strong',
                                            )}
                                        >
                                            <input
                                                type="radio"
                                                name="art"
                                                value={art}
                                                checked={data.art === art}
                                                onChange={() =>
                                                    form.setData('art', art)
                                                }
                                                className="sr-only"
                                            />
                                            <span className="mb-2 block h-20 overflow-hidden rounded-control bg-brand-900 px-1 pt-1">
                                                <Scene art={art} />
                                            </span>
                                            {t(`banners.art.${art}`)}
                                        </label>
                                    ))}
                                </div>
                            </FieldGroup>
                            <div className="space-y-2">
                                <PictureField
                                    name="file"
                                    label={t('banners.own')}
                                    size="800×600"
                                    value={data.picture}
                                    error={errors.file}
                                    onChange={(value) =>
                                        form.setData('picture', value)
                                    }
                                />
                                <p className="text-sm text-ink-muted">
                                    {t('banners.ownHint')}
                                </p>
                                {data.picture.preview ? (
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() =>
                                            form.setData('picture', {
                                                image: null,
                                                file: null,
                                                preview: null,
                                            })
                                        }
                                    >
                                        {t('banners.removePicture')}
                                    </Button>
                                ) : null}
                            </div>
                        </CardBody>
                    </Card>

                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <Button
                            type="submit"
                            size="lg"
                            loading={form.processing}
                        >
                            {t('home.admin.save')}
                        </Button>
                        {item.customised ? (
                            <Button
                                variant="ghost"
                                onClick={() => setConfirmReset(true)}
                            >
                                {t('home.admin.reset')}
                            </Button>
                        ) : null}
                    </div>
                </form>
            </div>
            <ConfirmDialog
                open={confirmReset}
                onClose={() => setConfirmReset(false)}
                onConfirm={restore}
                title={t('home.admin.resetTitle', { name: item.name })}
                description={t('banners.resetBody')}
                confirmLabel={t('home.admin.reset')}
                loading={resetting}
                destructive
            />
        </>
    );
}

PageBannerPage.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
