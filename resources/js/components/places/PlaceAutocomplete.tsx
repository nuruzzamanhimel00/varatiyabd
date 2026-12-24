import {
    Landmark,
    LoaderCircle,
    Map as MapIcon,
    MapPin,
    Route,
    Search,
} from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { KeyboardEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { fetchJson } from '@/components/discovery/useMapFetch';
import { Input } from '@/components/ui/Input';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizedHref } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { search } from '@/routes/map';
import { create as suggestCreate } from '@/routes/places/mine';
import type { MapSearchHit } from '@/types/map';

const MIN_CHARS = 2;

type Status = 'idle' | 'loading' | 'ready' | 'error';

/** A fixed choice above the results, such as "Your location". */
export type PlaceShortcut = {
    id: string;
    label: string;
    icon: ReactNode;
    onSelect: () => void;
};

export type PlaceAutocompleteProps = {
    onSelect: (hit: MapSearchHit) => void;
    /** Label and placeholder; the map's own search box by default. */
    label?: string;
    placeholder?: string;
    /** What is chosen now, for a box that keeps its choice. */
    value?: string;
    /** Only results with a position (areas without one are left out). */
    located?: boolean;
    shortcuts?: PlaceShortcut[];
    className?: string;
};

type Option =
    | { shortcut: PlaceShortcut; hit?: undefined }
    | { hit: MapSearchHit; shortcut?: undefined };

type SearchResponse = { data: MapSearchHit[]; meta: { addresses: boolean } };

function HitIcon({ hit }: { hit: MapSearchHit }) {
    const Icon =
        hit.kind === 'region'
            ? MapIcon
            : hit.kind === 'place'
              ? Landmark
              : hit.type === 'road'
                ? Route
                : MapPin;

    return (
        <Icon
            aria-hidden="true"
            className="mt-0.5 size-5 shrink-0 text-brand-700"
        />
    );
}

/**
 * Search box of the map: areas, verified places, roads and addresses, in the page
 * language. Our own results show at once; roads and addresses join them when there
 * are few. WAI-ARIA combobox: arrow keys move through the list, Enter picks, Esc
 * closes. Requests are debounced and the previous one is cancelled.
 */
export function PlaceAutocomplete({
    onSelect,
    label,
    placeholder,
    value,
    located = false,
    shortcuts = [],
    className,
}: PlaceAutocompleteProps) {
    const t = useT();
    const { locale } = useLocale();
    const listId = useId();
    const [text, setText] = useState('');
    const [open, setOpen] = useState(false);
    const [status, setStatus] = useState<Status>('idle');
    const [items, setItems] = useState<MapSearchHit[]>([]);
    const [active, setActive] = useState(-1);
    const wrapper = useRef<HTMLDivElement>(null);
    const query = text.trim();
    // While nothing is being typed, a box that keeps its choice shows that choice.
    const [typing, setTyping] = useState(false);
    const options: Option[] = [
        ...shortcuts.map((shortcut) => ({ shortcut })),
        ...items
            .filter((hit) => !located || hit.latitude !== null)
            .map((hit) => ({ hit })),
    ];
    const results = options.length - shortcuts.length;

    useEffect(() => {
        if (query.length < MIN_CHARS) {
            setStatus('idle');
            setItems([]);

            return;
        }

        const controller = new AbortController();

        setStatus('loading');

        const timer = window.setTimeout(() => {
            const load = async () => {
                const url = (more: { addresses?: 1 }) =>
                    localizedHref(
                        search.url({ query: { q: query, ...more } }),
                        locale,
                    );
                const own = await fetchJson<SearchResponse>(
                    url({}),
                    controller.signal,
                );

                setItems(own.data);
                setActive(-1);

                if (own.meta.addresses) {
                    // Without them the search still works, so a failure here is not an error.
                    const more = await fetchJson<SearchResponse>(
                        url({ addresses: 1 }),
                        controller.signal,
                    ).catch(() => null);

                    if (controller.signal.aborted) {
                        return;
                    }

                    setItems([...own.data, ...(more?.data ?? [])]);
                }

                setStatus('ready');
            };

            load().catch(() => {
                if (!controller.signal.aborted) {
                    setStatus('error');
                }
            });
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [query, locale]);

    useEffect(() => {
        const close = (event: MouseEvent) => {
            if (!wrapper.current?.contains(event.target as Node)) {
                setOpen(false);
                setTyping(false);
            }
        };

        document.addEventListener('mousedown', close);

        return () => document.removeEventListener('mousedown', close);
    }, []);

    const choose = (option: Option) => {
        setText('');
        setItems([]);
        setOpen(false);
        setTyping(false);
        setActive(-1);

        if (option.hit) {
            onSelect(option.hit);
        } else {
            option.shortcut.onSelect();
        }
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'Escape') {
            // The browser would empty a search box, which opens the list again.
            event.preventDefault();
            setOpen(false);
            setTyping(false);

            return;
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (options.length === 0) {
                return;
            }

            event.preventDefault();
            setOpen(true);
            setActive((current) =>
                event.key === 'ArrowDown'
                    ? (current + 1) % options.length
                    : (Math.max(current, 0) - 1 + options.length) %
                      options.length,
            );

            return;
        }

        // Enter without a choice takes the first result, as search boxes do.
        const chosen =
            options[active] ?? (results > 0 ? options[shortcuts.length] : null);

        if (event.key === 'Enter' && open && chosen) {
            event.preventDefault();
            choose(chosen);
        }
    };

    const kind = (hit: MapSearchHit): string =>
        hit.kind === 'region'
            ? t(`map.search.level.${hit.level}`)
            : hit.kind === 'place'
              ? t(`places.category.${hit.category}`)
              : t(`map.search.type.${hit.type}`);

    const searching = query.length >= MIN_CHARS;
    const showPanel = open && (searching || shortcuts.length > 0);
    const message =
        status === 'loading'
            ? t('places.picker.loading')
            : status === 'error'
              ? t('places.picker.error')
              : status === 'ready' && results === 0
                ? t('places.picker.empty')
                : status === 'ready'
                  ? t('places.picker.count', { count: results })
                  : '';

    return (
        <div ref={wrapper} className={cn('relative', className)}>
            <label htmlFor={`${listId}-input`} className="sr-only">
                {label ?? t('places.picker.label')}
            </label>
            <div className="relative">
                <Input
                    id={`${listId}-input`}
                    type="search"
                    role="combobox"
                    aria-expanded={showPanel}
                    aria-controls={listId}
                    aria-autocomplete="list"
                    aria-activedescendant={
                        showPanel && active >= 0
                            ? `${listId}-option-${active}`
                            : undefined
                    }
                    autoComplete="off"
                    maxLength={60}
                    placeholder={placeholder ?? t('places.picker.placeholder')}
                    value={typing || value === undefined ? text : value}
                    leadingIcon={
                        <Search aria-hidden="true" className="size-5" />
                    }
                    onChange={(event) => {
                        setText(event.target.value);
                        setTyping(true);
                        setOpen(true);
                    }}
                    onFocus={(event) => {
                        setOpen(true);

                        if (value !== undefined) {
                            event.target.select();
                        }
                    }}
                    onBlur={(event) => {
                        if (!wrapper.current?.contains(event.relatedTarget)) {
                            setOpen(false);
                            setTyping(false);
                        }
                    }}
                    onKeyDown={onKeyDown}
                />
                {status === 'loading' ? (
                    <LoaderCircle
                        aria-hidden="true"
                        className="absolute top-1/2 right-3 size-5 -translate-y-1/2 animate-spin text-ink-muted motion-reduce:animate-none"
                    />
                ) : null}
            </div>

            <p role="status" aria-live="polite" className="sr-only">
                {showPanel ? message : ''}
            </p>

            {showPanel ? (
                <div className="absolute z-30 mt-1 max-h-[60dvh] w-full min-w-64 overflow-hidden overflow-y-auto rounded-card border border-line bg-surface shadow-raised">
                    <ul
                        id={listId}
                        role="listbox"
                        aria-label={label ?? t('places.picker.label')}
                    >
                        {options.map((option, position) => (
                            <li
                                key={
                                    option.hit
                                        ? `${option.hit.kind}-${position}-${option.hit.name}`
                                        : option.shortcut.id
                                }
                                id={`${listId}-option-${position}`}
                                role="option"
                                aria-selected={position === active}
                                onMouseDown={(event) => event.preventDefault()}
                                onClick={() => choose(option)}
                                onMouseMove={() => setActive(position)}
                                className={cn(
                                    'flex min-h-11 cursor-pointer items-start gap-3 px-3 py-2',
                                    position === active && 'bg-brand-50',
                                )}
                            >
                                {option.hit ? (
                                    <>
                                        <HitIcon hit={option.hit} />
                                        <span className="min-w-0">
                                            <span className="block text-base font-medium break-words text-ink">
                                                {option.hit.name}
                                            </span>
                                            <span className="block text-sm text-ink-muted">
                                                {kind(option.hit)}
                                                {option.hit.detail
                                                    ? ` · ${option.hit.detail}`
                                                    : ''}
                                            </span>
                                        </span>
                                    </>
                                ) : (
                                    <>
                                        {option.shortcut.icon}
                                        <span className="text-base font-medium text-ink">
                                            {option.shortcut.label}
                                        </span>
                                    </>
                                )}
                            </li>
                        ))}
                    </ul>
                    {searching && (status !== 'ready' || results === 0) ? (
                        <p className="px-3 py-3 text-base text-ink-muted">
                            {message}
                        </p>
                    ) : null}
                    {items.some((hit) => hit.kind === 'address') ? (
                        <p className="border-t border-line px-3 py-1.5 text-sm text-ink-muted">
                            {t('map.search.credit')}
                        </p>
                    ) : null}
                    {searching && status === 'ready' && results === 0 ? (
                        <p className="border-t border-line px-3 py-2 text-sm">
                            <AppLink
                                href={suggestCreate.url()}
                                className="font-semibold text-brand-700 underline underline-offset-4"
                            >
                                {t('places.picker.suggest')}
                            </AppLink>
                        </p>
                    ) : null}
                </div>
            ) : null}
        </div>
    );
}
