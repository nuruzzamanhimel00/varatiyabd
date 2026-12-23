import { useForm, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import {
    PlaceFormFields,
    placeFieldIds,
} from '@/components/places/PlaceFormFields';
import { PageTitle } from '@/components/PageTitle';
import { ErrorSummary } from '@/components/support/ErrorSummary';
import { Button } from '@/components/ui/Button';
import { Card, CardBody } from '@/components/ui/Card';
import { FormField } from '@/components/ui/FormField';
import { Textarea } from '@/components/ui/Textarea';
import { useT } from '@/hooks/useT';
import { DashboardLayout } from '@/layouts';
import { index, store } from '@/routes/places/mine';
import type { CoordinateBounds } from '@/types/places';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    categories: string[];
    bounds: CoordinateBounds;
    note_max: number;
}>;

export default function SuggestPlace() {
    const t = useT();
    const localize = useLocalizedUrl();
    const { categories, bounds, note_max } = usePage<Props>().props;

    const form = useForm({
        name_bn: '',
        name_en: '',
        category: '',
        address: '',
        latitude: '',
        longitude: '',
        note: '',
    });
    const errors = form.errors as Record<string, string>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(localize(store.url()), { preserveScroll: true });
    };

    return (
        <>
            <PageTitle title={t('places.suggest.title')} />
            <div className="mx-auto max-w-3xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center gap-1.5 text-base font-medium text-brand-700 underline-offset-4 hover:underline"
                >
                    <ArrowLeft aria-hidden="true" className="size-4" />
                    {t('places.suggest.back')}
                </AppLink>

                <h1 className="mt-2 text-2xl font-semibold text-ink sm:text-3xl">
                    {t('places.suggest.title')}
                </h1>
                <p className="mt-1 text-base text-ink-muted">
                    {t('places.suggest.subtitle')}
                </p>

                <Card className="mt-6">
                    <CardBody>
                        <form
                            onSubmit={submit}
                            noValidate
                            aria-busy={form.processing}
                            className="space-y-5"
                        >
                            <ErrorSummary
                                errors={errors}
                                fields={{
                                    name_bn: {
                                        id: placeFieldIds.name_bn,
                                        label: t('places.field.nameBn'),
                                    },
                                    name_en: {
                                        id: placeFieldIds.name_en,
                                        label: t('places.field.nameEn'),
                                    },
                                    category: {
                                        id: placeFieldIds.category,
                                        label: t('places.field.category'),
                                    },
                                    address: {
                                        id: placeFieldIds.address,
                                        label: t('places.field.address'),
                                    },
                                    note: {
                                        id: 'place-note',
                                        label: t('places.suggest.note'),
                                    },
                                }}
                            />

                            <PlaceFormFields
                                values={form.data}
                                errors={errors}
                                categories={categories}
                                bounds={bounds}
                                onChange={(field, value) => {
                                    form.setData(field, value);
                                    form.clearErrors(field);
                                }}
                            />

                            <FormField
                                id="place-note"
                                label={t('places.suggest.note')}
                                optional
                                helper={t('places.suggest.noteHelper')}
                                error={errors.note}
                            >
                                <Textarea
                                    name="note"
                                    rows={3}
                                    maxLength={note_max}
                                    value={form.data.note}
                                    onChange={(event) =>
                                        form.setData('note', event.target.value)
                                    }
                                />
                            </FormField>

                            <Button type="submit" loading={form.processing}>
                                {t('places.suggest.submit')}
                            </Button>
                        </form>
                    </CardBody>
                </Card>
            </div>
        </>
    );
}

SuggestPlace.layout = (page: ReactNode) => (
    <DashboardLayout>{page}</DashboardLayout>
);
