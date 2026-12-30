import { router, usePage } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Button, FormField, Select } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatTaka } from '@/lib/format';
import { heroSearchParams } from '@/lib/home';
import { localizedHref } from '@/lib/locale';
import { publicNav } from '@/lib/nav';
import type { FilterLists } from '@/types/discovery';
import { LocationFilter } from './LocationFilter';
import type { LocationValue } from './LocationFilter';
import { NearMeButton } from './NearMeButton';

export type HeroSearchProps = {
    options: FilterLists;
};

const RENTS = [5000, 10000, 15000, 20000, 30000, 50000, 100000];

/**
 * Home page search card: division and district, category, property type and
 * the highest rent, plus a "near me" shortcut to the map. Submits to the
 * property search page (a normal GET visit, so the URL stays shareable).
 */
export function HeroSearch({ options }: HeroSearchProps) {
    const t = useT();
    const { locale } = useLocale();
    const { settings } = usePage().props;
    const [busy, setBusy] = useState(false);
    const [category, setCategory] = useState('');
    const [subcategory, setSubcategory] = useState('');
    const [maxRent, setMaxRent] = useState('');
    const [location, setLocation] = useState<LocationValue>({
        division: null,
        district: null,
        upazila: null,
        area: null,
    });
    const typeGroups = options.categories.filter(
        (option) => category === '' || option.slug === category,
    );

    const submit = (event: FormEvent) => {
        event.preventDefault();

        router.get(
            localizedHref(publicNav.properties, locale),
            heroSearchParams(
                {
                    category,
                    subcategory,
                    division: location.division,
                    district: location.district,
                    maxRent,
                },
                options.categories,
            ),
            {
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <form
            onSubmit={submit}
            role="search"
            data-tour="search"
            aria-label={t('discovery.home.searchLabel')}
            className="rounded-sheet border border-line bg-surface p-4 shadow-raised sm:p-6"
        >
            <div className="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4 lg:grid-cols-5">
                <LocationFilter
                    className="contents"
                    idPrefix="hero"
                    levels={['division', 'district']}
                    value={location}
                    onChange={setLocation}
                    divisions={options.divisions}
                />
                <FormField label={t('home.hero.category')} id="hero-category">
                    <Select
                        value={category}
                        onChange={(event) => {
                            setCategory(event.target.value);
                            setSubcategory('');
                        }}
                    >
                        <option value="">{t('home.hero.anyCategory')}</option>
                        {options.categories.map((option) => (
                            <option key={option.id} value={option.slug}>
                                {option.name}
                            </option>
                        ))}
                    </Select>
                </FormField>
                <FormField label={t('home.hero.type')} id="hero-type">
                    <Select
                        value={subcategory}
                        onChange={(event) => setSubcategory(event.target.value)}
                    >
                        <option value="">{t('home.hero.anyType')}</option>
                        {typeGroups.map((group) => (
                            <optgroup key={group.id} label={group.name}>
                                {group.subcategories.map((option) => (
                                    <option key={option.id} value={option.slug}>
                                        {option.name}
                                    </option>
                                ))}
                            </optgroup>
                        ))}
                    </Select>
                </FormField>
                <FormField
                    label={t('home.hero.maxRent')}
                    id="hero-rent"
                    className="col-span-2 lg:col-span-1"
                >
                    <Select
                        value={maxRent}
                        onChange={(event) => setMaxRent(event.target.value)}
                    >
                        <option value="">{t('home.hero.anyRent')}</option>
                        {RENTS.map((rent) => (
                            <option key={rent} value={rent}>
                                {t('home.hero.upTo', {
                                    rent: formatTaka(rent, locale),
                                })}
                            </option>
                        ))}
                    </Select>
                </FormField>
            </div>

            <div className="mt-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                <Button
                    type="submit"
                    size="lg"
                    loading={busy}
                    leadingIcon={
                        <Search aria-hidden="true" className="size-5" />
                    }
                    className="sm:min-w-52"
                >
                    {t('common.search')}
                </Button>
                {settings.map.enabled && settings.map.gps_enabled ? (
                    <NearMeButton />
                ) : null}
            </div>
        </form>
    );
}
