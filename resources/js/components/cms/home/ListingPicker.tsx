import { Plus, Search, X } from 'lucide-react';
import { useState } from 'react';
import { ReorderButtons } from '@/components/catalog/ReorderButtons';
import { fetchJson } from '@/components/discovery/useMapFetch';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { Button, FormField, Input } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { moveItem } from '@/lib/cms';
import { listings as listingSearch } from '@/routes/admin/homepage';
import type { PickedListing } from '@/types/home';

function ListingText({ listing }: { listing: PickedListing }) {
    const t = useT();

    return (
        <div className="flex min-w-0 flex-1 items-center gap-3">
            <div className="size-14 shrink-0 overflow-hidden rounded-control bg-surface-sunken">
                {listing.cover_url ? (
                    <img
                        src={listing.cover_url}
                        alt=""
                        loading="lazy"
                        className="size-full object-cover"
                    />
                ) : null}
            </div>
            <div className="min-w-0">
                <p className="text-base font-medium break-words text-ink">
                    {listing.title}
                </p>
                <p className="text-sm text-ink-muted">{listing.location}</p>
                {!listing.public ? (
                    <p className="text-sm font-medium text-warning-fg">
                        {t('home.admin.notPublic')}
                    </p>
                ) : null}
            </div>
        </div>
    );
}

/** Search the public listings and keep an ordered list of the chosen ones. */
export function ListingPicker({
    value,
    onChange,
    max,
}: {
    value: PickedListing[];
    onChange: (value: PickedListing[]) => void;
    max: number;
}) {
    const t = useT();
    const localize = useLocalizedUrl();
    const [query, setQuery] = useState('');
    const [status, setStatus] = useState<'idle' | 'loading' | 'error'>('idle');
    const [results, setResults] = useState<PickedListing[] | null>(null);
    const chosen = new Set(value.map((listing) => listing.id));

    const search = async () => {
        setStatus('loading');

        try {
            const { data } = await fetchJson<{ data: PickedListing[] }>(
                localize(listingSearch.url({ query: { q: query.trim() } })),
            );
            setResults(data);
            setStatus('idle');
        } catch {
            setStatus('error');
        }
    };

    return (
        <div className="space-y-5">
            <div>
                <h3 className="text-base font-semibold text-ink">
                    {t('home.admin.picked')}
                </h3>
                {value.length === 0 ? (
                    <p className="mt-1 text-base text-ink-muted">
                        {t('home.admin.pickedEmpty')}
                    </p>
                ) : (
                    <ol className="mt-2 divide-y divide-line rounded-card border border-line">
                        {value.map((listing, index) => (
                            <li
                                key={listing.id}
                                className="flex flex-wrap items-center justify-between gap-2 p-3"
                            >
                                <ListingText listing={listing} />
                                <div className="flex gap-1">
                                    <ReorderButtons
                                        name={listing.title}
                                        disableUp={index === 0}
                                        disableDown={index === value.length - 1}
                                        onMove={(direction) =>
                                            onChange(
                                                moveItem(
                                                    value,
                                                    index,
                                                    direction === 'up' ? -1 : 1,
                                                ),
                                            )
                                        }
                                    />
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t(
                                            'home.admin.removeNamed',
                                            { name: listing.title },
                                        )}
                                        onClick={() =>
                                            onChange(
                                                value.filter(
                                                    (item) =>
                                                        item.id !== listing.id,
                                                ),
                                            )
                                        }
                                    >
                                        <X
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ol>
                )}
            </div>

            <div>
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <FormField
                        label={t('home.admin.findListing')}
                        className="flex-1"
                    >
                        <Input
                            type="search"
                            maxLength={100}
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            onKeyDown={(event) => {
                                // Enter searches here; it must not save the whole form.
                                if (event.key === 'Enter') {
                                    event.preventDefault();
                                    void search();
                                }
                            }}
                            leadingIcon={<Search />}
                        />
                    </FormField>
                    <Button
                        variant="secondary"
                        loading={status === 'loading'}
                        onClick={() => void search()}
                    >
                        {t('common.search')}
                    </Button>
                </div>
                <div aria-live="polite">
                    {status === 'error' ? (
                        <p className="mt-3 text-base text-danger-fg">
                            {t('home.admin.findError')}
                        </p>
                    ) : results?.length === 0 ? (
                        <p className="mt-3 text-base text-ink-muted">
                            {t('home.admin.findEmpty')}
                        </p>
                    ) : null}
                </div>
                {results && results.length > 0 ? (
                    <ul className="mt-3 divide-y divide-line rounded-card border border-line">
                        {results.map((listing) => (
                            <li
                                key={listing.id}
                                className="flex items-center justify-between gap-2 p-3"
                            >
                                <ListingText listing={listing} />
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={
                                        chosen.has(listing.id) ||
                                        value.length >= max
                                    }
                                    aria-label={t('home.admin.addNamed', {
                                        name: listing.title,
                                    })}
                                    leadingIcon={
                                        <Plus
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                    }
                                    onClick={() =>
                                        onChange([...value, listing])
                                    }
                                >
                                    {t(
                                        chosen.has(listing.id)
                                            ? 'home.admin.added'
                                            : 'home.admin.add',
                                    )}
                                </Button>
                            </li>
                        ))}
                    </ul>
                ) : null}
            </div>
        </div>
    );
}
