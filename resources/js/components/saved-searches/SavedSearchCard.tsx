import { router } from '@inertiajs/react';
import { Map as MapIcon, Pencil, Search, Trash2 } from 'lucide-react';
import { useId, useState } from 'react';
import type { FormEvent } from 'react';
import { buildChips } from '@/components/discovery/filterParams';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { Card } from '@/components/ui/Card';
import { Checkbox } from '@/components/ui/Checkbox';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { focusFirstInvalidSoon } from '@/lib/a11y';
import { formatDate } from '@/lib/format';
import { notifications, update } from '@/routes/saved-searches';
import type { SavedSearchRow } from '@/types/saved-searches';

export type SavedSearchCardProps = {
    search: SavedSearchRow;
    onDelete: (search: SavedSearchRow) => void;
    /** Called when an update request fails (the page shows one alert). */
    onFailed: () => void;
    onSucceeded: () => void;
};

/**
 * One saved search: name (renamed in place), the filters as chips, an alerts
 * switch, "Open" and "Delete". Every control is at least 44px.
 * States: reading / renaming (with inline validation) / saving (controls locked).
 */
export function SavedSearchCard({
    search,
    onDelete,
    onFailed,
    onSucceeded,
}: SavedSearchCardProps) {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const nameId = useId();
    const [renaming, setRenaming] = useState(false);
    const [name, setName] = useState(search.name);
    const [nameError, setNameError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const chips = buildChips(search.filters, search.selected, t, locale, []);

    const send = (
        url: string,
        data: Record<string, string | boolean>,
        onOk?: () => void,
    ) => {
        setBusy(true);
        router.patch(localize(url), data, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                onSucceeded();
                onOk?.();
            },
            onError: (errors) => {
                if (errors.name) {
                    setNameError(errors.name);
                    focusFirstInvalidSoon();
                } else {
                    onFailed();
                }
            },
            onHttpException: () => {
                onFailed();

                return false;
            },
            onNetworkError: () => onFailed(),
            onFinish: () => setBusy(false),
        });
    };

    const startRenaming = () => {
        setName(search.name);
        setNameError(null);
        setRenaming(true);
    };

    const submitName = (event: FormEvent) => {
        event.preventDefault();

        if (name.trim() === '') {
            setNameError(t('savedSearches.name.required'));
            focusFirstInvalidSoon();

            return;
        }

        send(update(search.id).url, { name: name.trim() }, () =>
            setRenaming(false),
        );
    };

    const toggleNotify = (notify: boolean) =>
        send(notifications(search.id).url, { notify });

    return (
        <Card as="li" className="space-y-4 p-4 sm:p-5">
            <div className="flex items-start gap-2">
                {renaming ? (
                    <form
                        onSubmit={submitName}
                        className="min-w-0 flex-1 space-y-3"
                        noValidate
                    >
                        <FormField
                            label={t('savedSearches.name.label')}
                            error={nameError}
                            id={nameId}
                        >
                            <Input
                                name="name"
                                value={name}
                                maxLength={120}
                                autoComplete="off"
                                autoFocus
                                onChange={(event) =>
                                    setName(event.target.value)
                                }
                            />
                        </FormField>
                        <div className="flex flex-wrap gap-2">
                            <Button type="submit" loading={busy}>
                                {t('savedSearches.save')}
                            </Button>
                            <Button
                                variant="ghost"
                                onClick={() => setRenaming(false)}
                            >
                                {t('savedSearches.cancel')}
                            </Button>
                        </div>
                    </form>
                ) : (
                    <>
                        <h2 className="min-w-0 flex-1 text-lg leading-snug font-semibold break-words text-ink">
                            {search.name}
                        </h2>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={t('savedSearches.renameNamed', {
                                name: search.name,
                            })}
                            onClick={startRenaming}
                        >
                            <Pencil aria-hidden="true" className="size-5" />
                        </Button>
                    </>
                )}
            </div>

            <ul
                aria-label={t('discovery.activeFilters')}
                className="flex flex-wrap gap-2"
            >
                {chips.length === 0 ? (
                    <li className="text-sm text-ink-muted">
                        {t('savedSearches.noFilters')}
                    </li>
                ) : (
                    chips.map((chip) => (
                        <li key={chip.key}>
                            <Badge tone="brand">{chip.label}</Badge>
                        </li>
                    ))
                )}
            </ul>

            <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-muted">
                <Badge
                    tone="neutral"
                    icon={
                        search.source === 'map' ? (
                            <MapIcon aria-hidden="true" />
                        ) : (
                            <Search aria-hidden="true" />
                        )
                    }
                >
                    {t(`savedSearches.source.${search.source}`)}
                </Badge>
                <span>
                    {search.last_notified_at
                        ? t('savedSearches.lastNotified', {
                              date: formatDate(search.last_notified_at, locale),
                          })
                        : t('savedSearches.neverNotified')}
                </span>
            </p>

            <Checkbox
                label={t('savedSearches.notify.label')}
                description={t('savedSearches.notify.hint')}
                checked={search.notify}
                disabled={busy}
                onChange={(event) => toggleNotify(event.target.checked)}
            />

            <div className="flex flex-wrap gap-2 border-t border-line pt-4">
                <ButtonLink
                    href={search.open_url}
                    aria-label={t('savedSearches.openNamed', {
                        name: search.name,
                    })}
                    leadingIcon={
                        <Search aria-hidden="true" className="size-5" />
                    }
                >
                    {t('savedSearches.open')}
                </ButtonLink>
                <Button
                    variant="outline"
                    aria-label={t('savedSearches.deleteNamed', {
                        name: search.name,
                    })}
                    leadingIcon={
                        <Trash2 aria-hidden="true" className="size-5" />
                    }
                    onClick={() => onDelete(search)}
                >
                    {t('savedSearches.delete')}
                </Button>
            </div>
        </Card>
    );
}
