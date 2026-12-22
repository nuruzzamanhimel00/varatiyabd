import { router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ImagePlus, Star, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { ConfirmDialog } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { localizedHref } from '@/lib/locale';
import { cn } from '@/lib/utils';
import {
    cover,
    destroy,
    reorder,
    store,
} from '@/routes/seller/properties/images';
import type {
    ImageLimits,
    PropertyFormPageProps,
    PropertyImageRow,
} from '@/types/seller-property';

export type ImageManagerProps = {
    propertyId: number;
    images: PropertyImageRow[];
    limits: ImageLimits;
    /** False while the listing is under review or archived. */
    editable: boolean;
};

type Upload = {
    key: number;
    name: string;
    progress: number;
    error: string | null;
    done: boolean;
};

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
let uploadKey = 1;

/**
 * Photo gallery manager: multi-select upload (one request per file, so each
 * file gets its own progress bar and error), cover selection, up/down
 * reordering and delete with confirmation. Every rule is enforced again on
 * the server.
 */
export function ImageManager({
    propertyId,
    images,
    limits,
    editable,
}: ImageManagerProps) {
    const t = useT();
    const { locale } = useLocale();
    const input = useRef<HTMLInputElement>(null);
    const [uploads, setUploads] = useState<Upload[]>([]);
    const [busy, setBusy] = useState(false);
    const [toDelete, setToDelete] = useState<PropertyImageRow | null>(null);
    const [deleting, setDeleting] = useState(false);
    const [announcement, setAnnouncement] = useState('');
    const list = useRef<HTMLUListElement>(null);

    const remaining = limits.max_count - images.length;
    const maxMb = Math.floor(limits.max_kb / 1024);
    const url = (path: string) => localizedHref(path, locale);

    function patchUpload(key: number, patch: Partial<Upload>): void {
        setUploads((current) =>
            current.map((upload) =>
                upload.key === key ? { ...upload, ...patch } : upload,
            ),
        );
    }

    /** Clears first so an identical message is announced again. */
    function announce(message: string): void {
        setAnnouncement('');
        requestAnimationFrame(() => setAnnouncement(message));
    }

    /**
     * Keep keyboard focus on the moved photo's controls: when the pressed
     * arrow is now disabled (first/last place) focus moves to its twin.
     */
    function refocusMove(imageId: number, direction: -1 | 1): void {
        requestAnimationFrame(() => {
            const pressed = list.current?.querySelector<HTMLButtonElement>(
                `[data-image-id="${imageId}"][data-move="${direction === -1 ? 'up' : 'down'}"]`,
            );
            const twin = list.current?.querySelector<HTMLButtonElement>(
                `[data-image-id="${imageId}"][data-move="${direction === -1 ? 'down' : 'up'}"]`,
            );

            (pressed && !pressed.disabled ? pressed : twin)?.focus();
        });
    }

    function precheck(file: File): string | null {
        if (!ALLOWED_TYPES.includes(file.type)) {
            return t('properties.images.errorType');
        }

        if (file.size > limits.max_kb * 1024) {
            return t('properties.images.errorSize', { max: maxMb });
        }

        return null;
    }

    function send(file: File, key: number): Promise<void> {
        return new Promise((resolve) => {
            router.post(
                url(store.url({ property: propertyId })),
                { images: [file] },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    preserveState: true,
                    onProgress: (event) =>
                        patchUpload(key, {
                            progress: event?.percentage ?? 0,
                        }),
                    onSuccess: () =>
                        patchUpload(key, { done: true, progress: 100 }),
                    onError: (errors) =>
                        patchUpload(key, {
                            error:
                                errors.images ??
                                errors['images.0'] ??
                                t('properties.images.errorGeneric'),
                        }),
                    onFinish: () => resolve(),
                },
            );
        });
    }

    async function upload(files: File[]): Promise<void> {
        const accepted = files.slice(0, Math.max(remaining, 0));
        const entries: Upload[] = files.map((file, index) => ({
            key: uploadKey++,
            name: file.name,
            progress: 0,
            done: false,
            error:
                index >= accepted.length
                    ? t('properties.images.errorLimit', {
                          max: limits.max_count,
                      })
                    : precheck(file),
        }));

        setUploads((current) => [
            ...current.filter((u) => !u.done),
            ...entries,
        ]);
        setBusy(true);

        for (const [index, file] of files.entries()) {
            if (entries[index].error === null) {
                await send(file, entries[index].key);
            }
        }

        setBusy(false);
        setAnnouncement(t('properties.images.uploadFinished'));
    }

    function move(index: number, direction: -1 | 1): void {
        const target = index + direction;

        if (target < 0 || target >= images.length) {
            return;
        }

        const order = images.map((image) => image.id);
        [order[index], order[target]] = [order[target], order[index]];
        const position = localizeDigits(target + 1, locale);

        // The new order shows at once; Inertia restores the old props if the
        // request fails.
        router
            .optimistic<PropertyFormPageProps>((props) => ({
                images: order.flatMap((id, place) => {
                    const image = props.images.find((row) => row.id === id);

                    return image ? [{ ...image, sort_order: place + 1 }] : [];
                }),
            }))
            .post(
                url(reorder.url({ property: propertyId })),
                { order },
                {
                    preserveScroll: true,
                    preserveState: true,
                    onError: () =>
                        announce(t('properties.images.reorderFailed')),
                    onHttpException: () =>
                        announce(t('properties.images.reorderFailed')),
                    onNetworkError: () =>
                        announce(t('properties.images.reorderFailed')),
                },
            );

        announce(t('properties.images.moved', { position }));
        refocusMove(order[target], direction);
    }

    function makeCover(image: PropertyImageRow): void {
        router
            .optimistic<PropertyFormPageProps>((props) => ({
                images: props.images.map((row) => ({
                    ...row,
                    is_cover: row.id === image.id,
                })),
            }))
            .post(
                url(cover.url({ property: propertyId, image: image.id })),
                {},
                {
                    preserveScroll: true,
                    preserveState: true,
                    onSuccess: () =>
                        announce(t('properties.images.coverChanged')),
                    onError: () => announce(t('properties.images.coverFailed')),
                    onHttpException: () =>
                        announce(t('properties.images.coverFailed')),
                    onNetworkError: () =>
                        announce(t('properties.images.coverFailed')),
                },
            );
    }

    function confirmDelete(): void {
        if (!toDelete) {
            return;
        }

        setDeleting(true);
        router.delete(
            url(destroy.url({ property: propertyId, image: toDelete.id })),
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => {
                    setDeleting(false);
                    setToDelete(null);
                },
            },
        );
    }

    return (
        <div className="space-y-4">
            <p className="text-sm text-ink-muted">
                {t('properties.images.rules', {
                    max: limits.max_count,
                    size: maxMb,
                    width: limits.min_width,
                    height: limits.min_height,
                })}
            </p>

            {editable ? (
                <div>
                    <input
                        ref={input}
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        className="sr-only"
                        tabIndex={-1}
                        aria-hidden="true"
                        onChange={(event) => {
                            const files = Array.from(event.target.files ?? []);
                            event.target.value = '';

                            if (files.length > 0) {
                                void upload(files);
                            }
                        }}
                    />
                    <Button
                        variant="secondary"
                        onClick={() => input.current?.click()}
                        disabled={busy || remaining <= 0}
                        leadingIcon={
                            <ImagePlus aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('properties.images.add')}
                    </Button>
                    <span className="ml-3 text-sm text-ink-muted">
                        {t('properties.images.count', {
                            count: images.length,
                            max: limits.max_count,
                        })}
                    </span>
                </div>
            ) : (
                <Alert tone="info">{t('properties.images.locked')}</Alert>
            )}

            {uploads.length > 0 ? (
                <ul
                    className="space-y-2"
                    aria-label={t('properties.images.uploads')}
                >
                    {uploads.map((item) => (
                        <li
                            key={item.key}
                            className="rounded-control border border-line bg-surface px-3 py-2"
                        >
                            <div className="flex items-center justify-between gap-3 text-sm">
                                <span
                                    className="line-clamp-2 min-w-0 font-medium break-all text-ink"
                                    title={item.name}
                                >
                                    {item.name}
                                </span>
                                <span
                                    className={cn(
                                        'shrink-0',
                                        item.error
                                            ? 'text-danger-fg'
                                            : 'text-ink-muted',
                                    )}
                                >
                                    {item.error
                                        ? t('properties.images.failed')
                                        : item.done
                                          ? t('properties.images.uploaded')
                                          : `${localizeDigits(Math.round(item.progress), locale)}%`}
                                </span>
                            </div>
                            {item.error ? (
                                <p
                                    role="alert"
                                    className="mt-1 text-sm text-danger-fg"
                                >
                                    {item.error}
                                </p>
                            ) : (
                                <progress
                                    className="mt-1 h-1.5 w-full accent-brand-600"
                                    max={100}
                                    value={item.progress}
                                    aria-label={item.name}
                                />
                            )}
                        </li>
                    ))}
                </ul>
            ) : null}

            {images.length === 0 ? (
                <EmptyState
                    headingAs="h3"
                    icon={<ImagePlus />}
                    title={t('properties.images.emptyTitle')}
                    description={t('properties.images.emptyBody')}
                />
            ) : (
                <ul
                    ref={list}
                    className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    {images.map((image, index) => (
                        <li
                            key={image.id}
                            className="overflow-hidden rounded-card border border-line bg-surface"
                        >
                            <div className="relative aspect-4/3 bg-surface-sunken">
                                <img
                                    src={image.thumb_url}
                                    alt={t('properties.images.alt', {
                                        position: localizeDigits(
                                            index + 1,
                                            locale,
                                        ),
                                    })}
                                    loading="lazy"
                                    width={image.width ?? 480}
                                    height={image.height ?? 360}
                                    className="size-full object-cover"
                                />
                                {image.is_cover ? (
                                    <Badge
                                        tone="success"
                                        className="absolute top-2 left-2"
                                        icon={<Star aria-hidden="true" />}
                                    >
                                        {t('properties.images.cover')}
                                    </Badge>
                                ) : null}
                            </div>
                            {editable ? (
                                <div className="flex flex-wrap items-center gap-1 p-2">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t(
                                            'properties.images.moveUp',
                                        )}
                                        disabled={index === 0}
                                        data-image-id={image.id}
                                        data-move="up"
                                        onClick={() => move(index, -1)}
                                    >
                                        <ArrowUp
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t(
                                            'properties.images.moveDown',
                                        )}
                                        disabled={index === images.length - 1}
                                        data-image-id={image.id}
                                        data-move="down"
                                        onClick={() => move(index, 1)}
                                    >
                                        <ArrowDown
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        disabled={image.is_cover}
                                        onClick={() => makeCover(image)}
                                    >
                                        {t('properties.images.setCover')}
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="ml-auto text-danger-fg"
                                        aria-label={t(
                                            'properties.images.delete',
                                        )}
                                        disabled={busy}
                                        onClick={() => setToDelete(image)}
                                    >
                                        <Trash2
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    </Button>
                                </div>
                            ) : null}
                        </li>
                    ))}
                </ul>
            )}

            <p className="sr-only" role="status" aria-live="polite">
                {announcement}
            </p>

            <ConfirmDialog
                open={toDelete !== null}
                onClose={() => setToDelete(null)}
                onConfirm={confirmDelete}
                loading={deleting}
                destructive
                title={t('properties.images.deleteTitle')}
                description={t('properties.images.deleteBody')}
                confirmLabel={t('common.delete')}
            />
        </div>
    );
}
