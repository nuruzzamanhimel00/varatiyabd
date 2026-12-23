import { Landmark, LoaderCircle, Search } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { AppLink } from '@/components/AppLink';
import { placeLocation, placeName } from '@/components/places/placeName';
import { Input } from '@/components/ui/Input';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizedHref } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { autocomplete } from '@/routes/places';
import { create as suggestCreate } from '@/routes/places/mine';
import type { PlaceSuggestion } from '@/types/places';

const MIN_CHARS = 2;

type Status = 'idle' | 'loading' | 'ready' | 'error';

export type PlaceAutocompleteProps = {
    onSelect: (place: PlaceSuggestion) => void;
    className?: string;
};

/**
 * "Near a landmark" search box: typing suggests verified places (schools,
 * hospitals, stations ...) in the page language. WAI-ARIA combobox: arrow keys
 * move through the list, Enter picks, Esc closes. Requests are debounced and
 * the previous one is cancelled.
 */
export function PlaceAutocomplete({
    onSelect,
    className,
}: PlaceAutocompleteProps) {
    const t = useT();
    const { locale } = useLocale();
    const listId = useId();
    const [text, setText] = useState('');
    const [open, setOpen] = useState(false);
    const [status, setStatus] = useState<Status>('idle');
    const [items, setItems] = useState<PlaceSuggestion[]>([]);
    const [active, setActive] = useState(-1);
    const wrapper = useRef<HTMLDivElement>(null);
    const query = text.trim();

    useEffect(() => {
        if (query.length < MIN_CHARS) {
            setStatus('idle');
            setItems([]);

            return;
        }

        const controller = new AbortController();

        setStatus('loading');

        const timer = window.setTimeout(() => {
            fetch(
                localizedHref(
                    autocomplete.url({ query: { q: query } }),
                    locale,
                ),
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            )
                .then(async (response) => {
                    if (!response.ok) {
                        throw new Error(String(response.status));
                    }

                    return (await response.json()) as {
                        data: PlaceSuggestion[];
                    };
                })
                .then((body) => {
                    setItems(body.data);
                    setActive(-1);
                    setStatus('ready');
                })
                .catch(() => {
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
            }
        };

        document.addEventListener('mousedown', close);

        return () => document.removeEventListener('mousedown', close);
    }, []);

    const choose = (place: PlaceSuggestion) => {
        setText('');
        setItems([]);
        setOpen(false);
        setActive(-1);
        onSelect(place);
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'Escape') {
            setOpen(false);

            return;
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (items.length === 0) {
                return;
            }

            event.preventDefault();
            setOpen(true);
            setActive((current) =>
                event.key === 'ArrowDown'
                    ? (current + 1) % items.length
                    : (current - 1 + items.length) % items.length,
            );

            return;
        }

        if (event.key === 'Enter' && open && items[active]) {
            event.preventDefault();
            choose(items[active]);
        }
    };

    const showPanel = open && query.length >= MIN_CHARS;
    const message =
        status === 'loading'
            ? t('places.picker.loading')
            : status === 'error'
              ? t('places.picker.error')
              : status === 'ready' && items.length === 0
                ? t('places.picker.empty')
                : status === 'ready'
                  ? t('places.picker.count', { count: items.length })
                  : '';

    return (
        <div ref={wrapper} className={cn('relative', className)}>
            <label htmlFor={`${listId}-input`} className="sr-only">
                {t('places.picker.label')}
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
                    placeholder={t('places.picker.placeholder')}
                    value={text}
                    leadingIcon={
                        <Search aria-hidden="true" className="size-5" />
                    }
                    onChange={(event) => {
                        setText(event.target.value);
                        setOpen(true);
                    }}
                    onFocus={() => setOpen(true)}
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
                <div className="absolute z-30 mt-1 w-full min-w-64 overflow-hidden rounded-card border border-line bg-surface shadow-raised">
                    <ul
                        id={listId}
                        role="listbox"
                        aria-label={t('places.picker.label')}
                    >
                        {items.map((place, position) => {
                            const where = placeLocation(place, locale);

                            return (
                                <li
                                    key={place.id}
                                    id={`${listId}-option-${position}`}
                                    role="option"
                                    aria-selected={position === active}
                                    onMouseDown={(event) =>
                                        event.preventDefault()
                                    }
                                    onClick={() => choose(place)}
                                    onMouseMove={() => setActive(position)}
                                    className={cn(
                                        'flex min-h-11 cursor-pointer items-start gap-3 px-3 py-2',
                                        position === active && 'bg-brand-50',
                                    )}
                                >
                                    <Landmark
                                        aria-hidden="true"
                                        className="mt-0.5 size-5 shrink-0 text-brand-700"
                                    />
                                    <span className="min-w-0">
                                        <span className="block text-base font-medium break-words text-ink">
                                            {placeName(place, locale)}
                                        </span>
                                        <span className="block text-sm text-ink-muted">
                                            {t(
                                                `places.category.${place.category}`,
                                            )}
                                            {where ? ` · ${where}` : ''}
                                        </span>
                                    </span>
                                </li>
                            );
                        })}
                    </ul>
                    {status !== 'ready' || items.length === 0 ? (
                        <p className="px-3 py-3 text-base text-ink-muted">
                            {message}
                        </p>
                    ) : null}
                    {status === 'ready' && items.length === 0 ? (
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
