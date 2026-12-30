import { router, useForm, usePage } from '@inertiajs/react';
import { ExternalLink, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { ReorderButtons } from '@/components/catalog/ReorderButtons';
import {
    BilingualField,
    homeFieldId,
} from '@/components/cms/home/BilingualField';
import { BudgetField } from '@/components/cms/home/BudgetField';
import { CountersField } from '@/components/cms/home/CountersField';
import { ListingPicker } from '@/components/cms/home/ListingPicker';
import { PlacesField } from '@/components/cms/home/PlacesField';
import { PictureField } from '@/components/cms/home/PictureField';
import type { Picture } from '@/components/cms/home/PictureField';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { homeIcon } from '@/components/home/homeIcons';
import { PageTitle } from '@/components/PageTitle';
import { ErrorSummary } from '@/components/support/ErrorSummary';
import {
    Alert,
    Button,
    Card,
    CardBody,
    ConfirmDialog,
    FieldGroup,
    FormField,
    Input,
    Radio,
    Select,
} from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { moveItem } from '@/lib/cms';
import { publicNav } from '@/lib/nav';
import { youTubeLink } from '@/lib/youtube';
import { index, reset, update } from '@/routes/admin/homepage';
import type {
    Bilingual,
    CounterSource,
    EditorCounter,
    EditorItem,
    HomeSectionForm,
    PickedListing,
} from '@/types/home';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    section: HomeSectionForm;
    /** Address of each picture the section uses, by its stored name. */
    pictures: Record<string, string | null>;
    categories: { slug: string; name: string }[];
    listings: PickedListing[];
    icons: string[];
    interval_range: [number, number];
    minimum_range: [number, number];
    places: string[];
    budgets: number[];
    min_ceiling: number;
    /** Live totals per counter (numbers section only). */
    totals: Partial<Record<CounterSource, number>>;
    max_slides: number;
}>;

type SlideForm = Picture & { alt: Bilingual };

type FormData = {
    title: Bilingual;
    subtitle: Bilingual;
    button: Bilingual | null;
    sign: Bilingual | null;
    style: 'scene' | 'photos';
    counters: EditorCounter[];
    minimum: string;
    items: EditorItem[];
    limit: string;
    interval: string;
    slides: SlideForm[];
    images: (Picture & { slug: string; name: string })[];
    mode: 'auto' | 'manual';
    listings: PickedListing[];
    /** The one picture of the owner and the story section. */
    picture: Picture;
    video: string;
    places: string[];
    start: number;
    ceiling: number;
};

const blank = (): Bilingual => ({ bn: '', en: '' });
const noPicture: Picture = { image: null, file: null, preview: null };
const GROUPS = ['seeker', 'owner'] as const;

/** What the server gets for a picture: the new file, or the name it already has. */
const pictureData = ({ image, file }: Picture) => (file ? { file } : { image });

function replaceAt<T>(list: T[], position: number, patch: Partial<T>): T[] {
    return list.map((item, i) =>
        i === position ? { ...item, ...patch } : item,
    );
}

export default function HomeSectionPage() {
    const { section } = usePage<Props>().props;
    const [saves, setSaves] = useState(0);

    // Start again from the stored values after every save or reset.
    return (
        <HomeSectionEditor
            key={`${saves}:${JSON.stringify([section.content, section.settings])}`}
            onSaved={() => setSaves((count) => count + 1)}
        />
    );
}

function HomeSectionEditor({ onSaved }: { onSaved: () => void }) {
    const t = useT();
    const localize = useLocalizedUrl();
    const {
        section,
        pictures,
        categories,
        listings,
        icons,
        interval_range: intervalRange,
        minimum_range: minimumRange,
        places,
        budgets,
        min_ceiling: minCeiling,
        totals,
        max_slides: maxSlides,
    } = usePage<Props>().props;
    const { content, settings } = section;
    const isHow = section.key === 'how';
    const isFaq = section.key === 'faq';
    const [confirmReset, setConfirmReset] = useState(false);
    const [resetting, setResetting] = useState(false);

    const picture = (name: string | null | undefined): Picture =>
        name
            ? { image: name, file: null, preview: pictures[name] ?? null }
            : noPicture;

    const form = useForm<FormData>({
        title: content.title,
        subtitle: content.subtitle,
        button: content.button,
        sign: content.sign,
        style: settings.style,
        counters: settings.counters,
        minimum: String(settings.minimum),
        items: content.items,
        limit: String(settings.limit ?? ''),
        interval: String(settings.interval),
        slides: settings.slides.map((slide) => ({
            ...picture(slide.image),
            alt: slide.alt,
        })),
        images: categories.map((category) => ({
            ...category,
            ...picture(settings.images[category.slug]),
        })),
        mode: settings.mode,
        listings,
        picture: picture(settings.image),
        video: settings.video ? youTubeLink(settings.video) : '',
        places: settings.places ?? [],
        start: settings.start,
        ceiling: settings.ceiling,
    });
    const { data } = form;
    const errors = form.errors as Record<string, string>;

    const set = <K extends keyof FormData>(key: K, value: FormData[K]) =>
        form.setData((current) => ({ ...current, [key]: value }));

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((values) => ({
            title: values.title,
            subtitle: values.subtitle,
            ...(values.button ? { button: values.button } : {}),
            ...(values.sign ? { sign: values.sign } : {}),
            ...(section.key === 'stats'
                ? {
                      minimum: values.minimum,
                      counters: values.counters.map((counter) => ({
                          ...counter,
                          visible: counter.visible ? 1 : 0,
                      })),
                  }
                : {}),
            ...(section.key === 'budget'
                ? { start: values.start, ceiling: values.ceiling }
                : {}),
            ...(settings.places ? { places: values.places } : {}),
            ...(section.item_range ? { items: values.items } : {}),
            ...(section.limit_range ? { limit: values.limit } : {}),
            ...(section.key === 'hero'
                ? {
                      style: values.style,
                      interval: values.interval,
                      slides: values.slides.map((slide) => ({
                          ...pictureData(slide),
                          alt: slide.alt,
                      })),
                  }
                : {}),
            ...(section.key === 'categories'
                ? {
                      images: values.images.map((image) => ({
                          slug: image.slug,
                          ...pictureData(image),
                      })),
                  }
                : {}),
            ...(section.key === 'featured'
                ? {
                      mode: values.mode,
                      property_ids: values.listings.map(
                          (listing) => listing.id,
                      ),
                  }
                : {}),
            ...(section.key === 'story' ? { video: values.video.trim() } : {}),
            ...(settings.image ? pictureData(values.picture) : {}),
        }));
        form.post(localize(update.url(section.key)), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: onSaved,
        });
    };

    const restore = () => {
        router.delete(localize(reset.url(section.key)), {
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
    const [minItems, maxItems] = section.item_range ?? [0, 0];

    const itemRow = (item: EditorItem, position: number, number: number) => {
        // "How it works" keeps two lists in one; order only matters inside a group.
        const siblings = data.items
            .map((other, i) => ({ other, i }))
            .filter(({ other }) => other.group === item.group)
            .map(({ i }) => i);
        const place = siblings.indexOf(position);
        const name = t('home.admin.itemNumber', { number });

        const swap = (delta: -1 | 1) => {
            const target = siblings[place + delta];
            const next = [...data.items];
            [next[position], next[target]] = [next[target], next[position]];
            set('items', next);
        };

        return (
            <li
                key={position}
                className="space-y-4 rounded-card border border-line bg-surface-muted p-4"
            >
                <div className="flex items-center justify-between gap-2">
                    <h4 className="text-base font-semibold text-ink">{name}</h4>
                    <div className="flex gap-1">
                        <ReorderButtons
                            name={name}
                            disableUp={place === 0}
                            disableDown={place === siblings.length - 1}
                            onMove={(direction) =>
                                swap(direction === 'up' ? -1 : 1)
                            }
                        />
                        <Button
                            variant="ghost"
                            size="icon"
                            disabled={
                                data.items.length <= minItems ||
                                siblings.length === 1
                            }
                            aria-label={t('home.admin.removeNamed', { name })}
                            onClick={() =>
                                set(
                                    'items',
                                    data.items.filter((_, i) => i !== position),
                                )
                            }
                        >
                            <Trash2 aria-hidden="true" className="size-5" />
                        </Button>
                    </div>
                </div>
                {icons.length > 0 ? (
                    <FormField
                        id={homeFieldId(`items.${position}.icon`)}
                        label={t(
                            section.key === 'visit'
                                ? 'home.admin.spot'
                                : 'catalog.common.icon',
                        )}
                        error={errors[`items.${position}.icon`]}
                    >
                        {(props) => {
                            const Icon = homeIcon(item.icon);

                            return (
                                <div className="flex items-center gap-3">
                                    <Icon
                                        aria-hidden="true"
                                        className="size-8 shrink-0 text-brand-600"
                                    />
                                    <Select
                                        {...props}
                                        value={item.icon ?? ''}
                                        onChange={(event) =>
                                            set(
                                                'items',
                                                replaceAt(
                                                    data.items,
                                                    position,
                                                    {
                                                        icon: event.target
                                                            .value,
                                                    },
                                                ),
                                            )
                                        }
                                    >
                                        {icons.map((icon) => (
                                            <option key={icon} value={icon}>
                                                {t(`home.admin.icon.${icon}`)}
                                            </option>
                                        ))}
                                    </Select>
                                </div>
                            );
                        }}
                    </FormField>
                ) : null}
                <BilingualField
                    name={`items.${position}.title`}
                    label={t(
                        isFaq ? 'home.admin.question' : 'home.admin.itemTitle',
                    )}
                    value={item.title}
                    errors={errors}
                    maxLength={160}
                    required
                    onChange={(title) =>
                        set('items', replaceAt(data.items, position, { title }))
                    }
                />
                <BilingualField
                    name={`items.${position}.body`}
                    label={t(
                        isFaq ? 'home.admin.answer' : 'home.admin.itemBody',
                    )}
                    value={item.body}
                    errors={errors}
                    maxLength={isFaq ? 1000 : 320}
                    required
                    multiline
                    onChange={(body) =>
                        set('items', replaceAt(data.items, position, { body }))
                    }
                />
            </li>
        );
    };

    const itemList = (group: string | null) => (
        <>
            <ol className="space-y-4">
                {data.items
                    .map((item, position) => ({ item, position }))
                    .filter(
                        ({ item }) => group === null || item.group === group,
                    )
                    .map(({ item, position }, i) =>
                        itemRow(item, position, i + 1),
                    )}
            </ol>
            <Button
                variant="outline"
                disabled={data.items.length >= maxItems}
                leadingIcon={<Plus aria-hidden="true" className="size-5" />}
                onClick={() =>
                    set('items', [
                        ...data.items,
                        {
                            title: blank(),
                            body: blank(),
                            // The checklist takes the first thing that has no tip yet.
                            icon:
                                icons.find(
                                    (icon) =>
                                        section.key !== 'visit' ||
                                        !data.items.some(
                                            (item) => item.icon === icon,
                                        ),
                                ) ?? null,
                            group,
                        },
                    ])
                }
            >
                {t('home.admin.addItem')}
            </Button>
        </>
    );

    return (
        <>
            <PageTitle title={section.name} />
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <AppLink
                    href={index.url()}
                    className="inline-flex min-h-11 items-center text-base text-brand-700 underline-offset-4 hover:underline"
                >
                    {t('home.admin.back')}
                </AppLink>
                <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                        {section.name}
                    </h1>
                    <AppLink
                        href={publicNav.home}
                        className="inline-flex min-h-11 items-center gap-2 text-base font-semibold text-brand-700 underline-offset-4 hover:underline"
                    >
                        <ExternalLink aria-hidden="true" className="size-4" />
                        {t('home.admin.view')}
                    </AppLink>
                </div>
                {!section.visible ? (
                    <Alert tone="warning" className="mt-4">
                        {t('home.admin.hiddenNote')}
                    </Alert>
                ) : null}

                <form
                    onSubmit={submit}
                    noValidate
                    aria-busy={form.processing}
                    className="mt-6 space-y-6"
                >
                    <ErrorSummary errors={errors} fields={errorFields} />

                    <Card as="section" aria-labelledby="home-text-title">
                        <CardBody className="space-y-4">
                            <h2
                                id="home-text-title"
                                className="text-xl font-semibold text-ink"
                            >
                                {t('home.admin.text')}
                            </h2>
                            <p className="text-base text-ink-muted">
                                {t('home.admin.textHint')}
                            </p>
                            <BilingualField
                                name="title"
                                label={t('home.admin.heading')}
                                value={data.title}
                                errors={errors}
                                maxLength={160}
                                required
                                onChange={(value) => set('title', value)}
                            />
                            <BilingualField
                                name="subtitle"
                                label={t('home.admin.subtitle')}
                                value={data.subtitle}
                                errors={errors}
                                maxLength={320}
                                multiline
                                onChange={(value) => set('subtitle', value)}
                            />
                            {data.button ? (
                                <BilingualField
                                    name="button"
                                    label={t('home.admin.button')}
                                    value={data.button}
                                    errors={errors}
                                    maxLength={60}
                                    required
                                    onChange={(value) => set('button', value)}
                                />
                            ) : null}
                            {data.sign ? (
                                <BilingualField
                                    name="sign"
                                    label={t(
                                        section.key === 'approval' ||
                                            section.key === 'visit'
                                            ? 'home.admin.stamp'
                                            : 'home.admin.sign',
                                    )}
                                    value={data.sign}
                                    errors={errors}
                                    maxLength={24}
                                    required
                                    onChange={(value) => set('sign', value)}
                                />
                            ) : null}
                            {section.limit_range ? (
                                <FormField
                                    id="home-limit"
                                    label={t('home.admin.limit')}
                                    helper={t('home.admin.range', {
                                        min: section.limit_range[0],
                                        max: section.limit_range[1],
                                    })}
                                    error={errors.limit}
                                    required
                                    className="max-w-xs"
                                >
                                    <Input
                                        type="number"
                                        min={section.limit_range[0]}
                                        max={section.limit_range[1]}
                                        value={data.limit}
                                        onChange={(event) =>
                                            set('limit', event.target.value)
                                        }
                                    />
                                </FormField>
                            ) : null}
                        </CardBody>
                    </Card>

                    {section.key === 'hero' ? (
                        <Card>
                            <CardBody>
                                <FieldGroup
                                    legend={t('home.admin.style')}
                                    error={errors.style}
                                >
                                    {(['scene', 'photos'] as const).map(
                                        (style) => (
                                            <Radio
                                                key={style}
                                                name="style"
                                                checked={data.style === style}
                                                onChange={() =>
                                                    set('style', style)
                                                }
                                                label={t(
                                                    `home.admin.style.${style}`,
                                                )}
                                                description={t(
                                                    `home.admin.style.${style}Hint`,
                                                )}
                                            />
                                        ),
                                    )}
                                </FieldGroup>
                            </CardBody>
                        </Card>
                    ) : null}

                    {section.key === 'stats' ? (
                        <CountersField
                            counters={data.counters}
                            minimum={data.minimum}
                            range={minimumRange}
                            totals={totals}
                            errors={errors}
                            onCounters={(value) => set('counters', value)}
                            onMinimum={(value) => set('minimum', value)}
                        />
                    ) : null}

                    {section.key === 'hero' && data.style === 'photos' ? (
                        <Card as="section" aria-labelledby="home-slides-title">
                            <CardBody className="space-y-4">
                                <h2
                                    id="home-slides-title"
                                    className="text-xl font-semibold text-ink"
                                >
                                    {t('home.admin.slides')}
                                </h2>
                                <FormField
                                    id="home-interval"
                                    label={t('home.admin.interval')}
                                    helper={t('home.admin.range', {
                                        min: intervalRange[0],
                                        max: intervalRange[1],
                                    })}
                                    error={errors.interval}
                                    required
                                    className="max-w-xs"
                                >
                                    <Input
                                        type="number"
                                        min={intervalRange[0]}
                                        max={intervalRange[1]}
                                        value={data.interval}
                                        onChange={(event) =>
                                            set('interval', event.target.value)
                                        }
                                    />
                                </FormField>
                                <ol className="space-y-4">
                                    {data.slides.map((slide, position) => {
                                        const name = t(
                                            'home.admin.slideNumber',
                                            { number: position + 1 },
                                        );

                                        return (
                                            <li
                                                key={position}
                                                className="space-y-4 rounded-card border border-line bg-surface-muted p-4"
                                            >
                                                <div className="flex items-center justify-end gap-1">
                                                    <ReorderButtons
                                                        name={name}
                                                        disableUp={
                                                            position === 0
                                                        }
                                                        disableDown={
                                                            position ===
                                                            data.slides.length -
                                                                1
                                                        }
                                                        onMove={(direction) =>
                                                            set(
                                                                'slides',
                                                                moveItem(
                                                                    data.slides,
                                                                    position,
                                                                    direction ===
                                                                        'up'
                                                                        ? -1
                                                                        : 1,
                                                                ),
                                                            )
                                                        }
                                                    />
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        disabled={
                                                            data.slides
                                                                .length === 1
                                                        }
                                                        aria-label={t(
                                                            'home.admin.removeNamed',
                                                            { name },
                                                        )}
                                                        onClick={() =>
                                                            set(
                                                                'slides',
                                                                data.slides.filter(
                                                                    (_, i) =>
                                                                        i !==
                                                                        position,
                                                                ),
                                                            )
                                                        }
                                                    >
                                                        <Trash2
                                                            aria-hidden="true"
                                                            className="size-5"
                                                        />
                                                    </Button>
                                                </div>
                                                <PictureField
                                                    name={`slides.${position}.file`}
                                                    label={name}
                                                    size="1200×675"
                                                    value={slide}
                                                    error={
                                                        errors[
                                                            `slides.${position}.file`
                                                        ]
                                                    }
                                                    onChange={(value) =>
                                                        set(
                                                            'slides',
                                                            replaceAt(
                                                                data.slides,
                                                                position,
                                                                value,
                                                            ),
                                                        )
                                                    }
                                                />
                                                <BilingualField
                                                    name={`slides.${position}.alt`}
                                                    label={t('home.admin.alt')}
                                                    value={slide.alt}
                                                    errors={errors}
                                                    maxLength={190}
                                                    onChange={(alt) =>
                                                        set(
                                                            'slides',
                                                            replaceAt(
                                                                data.slides,
                                                                position,
                                                                { alt },
                                                            ),
                                                        )
                                                    }
                                                />
                                            </li>
                                        );
                                    })}
                                </ol>
                                <Button
                                    variant="outline"
                                    disabled={data.slides.length >= maxSlides}
                                    leadingIcon={
                                        <Plus
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    }
                                    onClick={() =>
                                        set('slides', [
                                            ...data.slides,
                                            { ...noPicture, alt: blank() },
                                        ])
                                    }
                                >
                                    {t('home.admin.addSlide')}
                                </Button>
                            </CardBody>
                        </Card>
                    ) : null}

                    {section.key === 'categories' ? (
                        <Card as="section" aria-labelledby="home-images-title">
                            <CardBody className="space-y-6">
                                <h2
                                    id="home-images-title"
                                    className="text-xl font-semibold text-ink"
                                >
                                    {t('home.admin.categoryImages')}
                                </h2>
                                {data.images.map((image, position) => (
                                    <PictureField
                                        key={image.slug}
                                        name={`images.${position}.file`}
                                        label={image.name}
                                        size="800×600"
                                        value={image}
                                        error={
                                            errors[`images.${position}.file`]
                                        }
                                        onChange={(value) =>
                                            set(
                                                'images',
                                                replaceAt(
                                                    data.images,
                                                    position,
                                                    value,
                                                ),
                                            )
                                        }
                                    />
                                ))}
                            </CardBody>
                        </Card>
                    ) : null}

                    {section.key === 'story' ? (
                        <Card>
                            <CardBody className="space-y-5">
                                <FormField
                                    id={homeFieldId('video')}
                                    label={t('home.admin.video')}
                                    helper={t('home.admin.videoHint')}
                                    error={errors.video}
                                >
                                    <Input
                                        type="url"
                                        inputMode="url"
                                        dir="ltr"
                                        maxLength={300}
                                        placeholder="https://youtu.be/..."
                                        value={data.video}
                                        onChange={(event) =>
                                            set('video', event.target.value)
                                        }
                                    />
                                </FormField>
                                <PictureField
                                    name="file"
                                    label={t('home.admin.poster')}
                                    size="1200×675"
                                    value={data.picture}
                                    error={errors.file}
                                    onChange={(value) => set('picture', value)}
                                />
                            </CardBody>
                        </Card>
                    ) : null}

                    {section.key === 'owner' ? (
                        <Card>
                            <CardBody>
                                <PictureField
                                    name="file"
                                    label={t('home.admin.picture')}
                                    size="800×600"
                                    value={data.picture}
                                    error={errors.file}
                                    onChange={(value) => set('picture', value)}
                                />
                            </CardBody>
                        </Card>
                    ) : null}

                    {section.key === 'featured' ? (
                        <Card>
                            <CardBody className="space-y-5">
                                <FieldGroup
                                    legend={t('home.admin.mode')}
                                    error={errors.mode ?? errors.property_ids}
                                >
                                    {(['auto', 'manual'] as const).map(
                                        (mode) => (
                                            <Radio
                                                key={mode}
                                                name="mode"
                                                checked={data.mode === mode}
                                                onChange={() =>
                                                    set('mode', mode)
                                                }
                                                label={t(
                                                    `home.admin.mode.${mode}`,
                                                )}
                                                description={t(
                                                    `home.admin.mode.${mode}Hint`,
                                                )}
                                            />
                                        ),
                                    )}
                                </FieldGroup>
                                {data.mode === 'manual' ? (
                                    <ListingPicker
                                        value={data.listings}
                                        max={12}
                                        onChange={(value) =>
                                            set('listings', value)
                                        }
                                    />
                                ) : null}
                            </CardBody>
                        </Card>
                    ) : null}

                    {section.item_range ? (
                        <Card as="section" aria-labelledby="home-items-title">
                            <CardBody className="space-y-4">
                                <h2
                                    id="home-items-title"
                                    className="text-xl font-semibold text-ink"
                                >
                                    {t(
                                        isFaq
                                            ? 'home.admin.questions'
                                            : isHow ||
                                                section.key === 'approval'
                                              ? 'home.admin.steps'
                                              : section.key === 'visit'
                                                ? 'home.admin.tips'
                                                : 'home.admin.reasons',
                                    )}
                                </h2>
                                {isHow
                                    ? GROUPS.map((group) => (
                                          <div
                                              key={group}
                                              className="space-y-4"
                                          >
                                              <h3 className="text-lg font-semibold text-ink">
                                                  {t(`home.how.${group}`)}
                                              </h3>
                                              {itemList(group)}
                                          </div>
                                      ))
                                    : itemList(null)}
                            </CardBody>
                        </Card>
                    ) : null}

                    {section.key === 'budget' ? (
                        <BudgetField
                            budgets={budgets}
                            minCeiling={minCeiling}
                            start={data.start}
                            ceiling={data.ceiling}
                            errors={errors}
                            onStart={(value) => set('start', value)}
                            onCeiling={(value) => set('ceiling', value)}
                        />
                    ) : null}

                    {settings.places ? (
                        <PlacesField
                            places={places}
                            value={data.places}
                            error={errors.places}
                            onChange={(value) => set('places', value)}
                        />
                    ) : null}

                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <Button
                            type="submit"
                            size="lg"
                            loading={form.processing}
                        >
                            {t('home.admin.save')}
                        </Button>
                        {section.customised ? (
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
                title={t('home.admin.resetTitle', { name: section.name })}
                description={t('home.admin.resetBody')}
                confirmLabel={t('home.admin.reset')}
                loading={resetting}
                destructive
            />
        </>
    );
}

HomeSectionPage.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
