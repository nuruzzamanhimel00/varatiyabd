import { router, usePage } from '@inertiajs/react';
import { LocateFixed, Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Alert, Button, FormField, Input, Select } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizedHref } from '@/lib/locale';
import { publicNav } from '@/lib/nav';
import type { FilterLists } from '@/types/discovery';
import { LocationFilter } from './LocationFilter';
import { useGeolocation } from './useGeolocation';

export type HeroSearchProps = {
    options: FilterLists;
};

/**
 * Home page search card: keyword, category, division and district, plus a
 * "near me" shortcut that opens the map search around the visitor. Submits to
 * the property list (a normal GET visit, so the URL stays shareable).
 */
export function HeroSearch({ options }: HeroSearchProps) {
    const t = useT();
    const { locale } = useLocale();
    const { settings } = usePage().props;
    const geolocation = useGeolocation();
    const [busy, setBusy] = useState(false);
    const [query, setQuery] = useState('');
    const [category, setCategory] = useState('');
    const [location, setLocation] = useState({
        division: null as number | null,
        district: null as number | null,
        upazila: null as number | null,
        area: null as number | null,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const params: Record<string, string | number> = {};

        if (query.trim() !== '') {
            params.q = query.trim();
        }

        if (category !== '') {
            params.category = category;
        }

        if (location.division !== null) {
            params.division = location.division;
        }

        if (location.district !== null) {
            params.district = location.district;
        }

        router.get(localizedHref(publicNav.properties, locale), params, {
            onStart: () => setBusy(true),
            onFinish: () => setBusy(false),
        });
    };

    const nearMe = async () => {
        const position = await geolocation.locate();

        if (position) {
            router.get(localizedHref(publicNav.mapSearch, locale), {
                lat: Number(position.lat.toFixed(6)),
                lng: Number(position.lng.toFixed(6)),
            });
        }
    };

    return (
        <form
            onSubmit={submit}
            role="search"
            aria-label={t('discovery.home.searchLabel')}
            className="rounded-sheet border border-line bg-surface p-4 shadow-raised sm:p-6"
        >
            <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <FormField label={t('discovery.filters.keyword')} id="hero-q">
                    <Input
                        type="search"
                        name="q"
                        enterKeyHint="search"
                        autoComplete="off"
                        maxLength={100}
                        value={query}
                        placeholder={t('discovery.filters.keywordPlaceholder')}
                        leadingIcon={<Search />}
                        onChange={(event) => setQuery(event.target.value)}
                    />
                </FormField>
                <FormField
                    label={t('discovery.filters.category')}
                    id="hero-category"
                >
                    <Select
                        value={category}
                        onChange={(event) => setCategory(event.target.value)}
                    >
                        <option value="">
                            {t('discovery.filters.any.category')}
                        </option>
                        {options.categories.map((option) => (
                            <option key={option.id} value={option.slug}>
                                {option.name}
                            </option>
                        ))}
                    </Select>
                </FormField>
                <LocationFilter
                    className="contents"
                    idPrefix="hero"
                    levels={['division', 'district']}
                    value={location}
                    onChange={setLocation}
                    divisions={options.divisions}
                />
            </div>

            <div className="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center">
                <Button
                    type="submit"
                    size="lg"
                    loading={busy}
                    className="sm:min-w-48"
                >
                    {t('common.search')}
                </Button>
                {settings.map.gps_enabled ? (
                    <Button
                        variant="outline"
                        size="lg"
                        loading={geolocation.status === 'locating'}
                        leadingIcon={
                            <LocateFixed
                                aria-hidden="true"
                                className="size-5"
                            />
                        }
                        onClick={() => void nearMe()}
                    >
                        {t('discovery.home.nearMe')}
                    </Button>
                ) : null}
            </div>

            {['denied', 'unavailable', 'timeout', 'unsupported'].includes(
                geolocation.status,
            ) ? (
                <Alert
                    tone="warning"
                    className="mt-4"
                    onDismiss={geolocation.reset}
                >
                    {t(`discovery.geo.${geolocation.status}`)}
                </Alert>
            ) : null}
        </form>
    );
}
