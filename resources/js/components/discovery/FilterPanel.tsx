import { LocateFixed, Search, X } from 'lucide-react';
import type { FormEvent } from 'react';
import {
    Alert,
    Button,
    Checkbox,
    FieldGroup,
    FormField,
    Input,
    Select,
} from '@/components/ui';
import { useT } from '@/hooks/useT';
import { useLocale } from '@/hooks/useLocale';
import { usePage } from '@inertiajs/react';
import { formatDecimal } from '@/lib/format';
import type { FilterLists, SelectedFilters } from '@/types/discovery';
import type { SharedProps } from '@/types/shared';
import { sanitizeNumber } from './filterParams';
import type { FilterDraft } from './filterParams';
import { LocationFilter } from './LocationFilter';
import { useGeolocation } from './useGeolocation';

export type FilterPanelProps = {
    draft: FilterDraft;
    onDraftChange: (draft: FilterDraft) => void;
    lists: FilterLists;
    selected: SelectedFilters;
    /** Filters fixed by the URL on landing pages (their controls are hidden). */
    locked: string[];
    onSubmit: () => void;
    onClear: () => void;
    /** Unique prefix so ids stay unique when the panel renders twice (sidebar + sheet). */
    idPrefix: string;
    submitLabel?: string;
    busy?: boolean;
};

/**
 * The search form: keyword, category, location cascade, rent, rooms,
 * furnishing, tenant type, size, availability, facilities, verified owner
 * and "near me". Controlled by the page; pressing Enter or the button submits.
 * Every control has a visible label; numeric fields use `inputMode="numeric"`
 * and accept Bangla digits.
 */
export function FilterPanel({
    draft,
    onDraftChange,
    lists,
    selected,
    locked,
    onSubmit,
    onClear,
    idPrefix,
    submitLabel,
    busy = false,
}: FilterPanelProps) {
    const t = useT();
    const { locale } = useLocale();
    const { config, settings } = usePage<SharedProps>().props;
    const geolocation = useGeolocation();
    const set = <K extends keyof FilterDraft>(key: K, value: FilterDraft[K]) =>
        onDraftChange({ ...draft, [key]: value });

    const category = lists.categories.find(
        (option) => option.slug === draft.category,
    );
    const locationLocked = locked.some((kind) =>
        ['division', 'district', 'upazila', 'area'].includes(kind),
    );
    const hasCenter = draft.lat !== null && draft.lng !== null;

    const nearMe = async () => {
        const position = await geolocation.locate();

        if (position) {
            onDraftChange({
                ...draft,
                lat: position.lat,
                lng: position.lng,
                radius: draft.radius ?? config.defaultRadius,
            });
        }
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSubmit();
    };

    return (
        <form onSubmit={submit} className="space-y-5" noValidate>
            <FormField
                label={t('discovery.filters.keyword')}
                id={`${idPrefix}-q`}
            >
                <Input
                    type="search"
                    name="q"
                    enterKeyHint="search"
                    autoComplete="off"
                    maxLength={100}
                    value={draft.q}
                    placeholder={t('discovery.filters.keywordPlaceholder')}
                    leadingIcon={<Search />}
                    onChange={(event) => set('q', event.target.value)}
                />
            </FormField>

            {locked.includes('category') ? null : (
                <>
                    <FormField
                        label={t('discovery.filters.category')}
                        id={`${idPrefix}-category`}
                    >
                        <Select
                            value={draft.category}
                            onChange={(event) =>
                                onDraftChange({
                                    ...draft,
                                    category: event.target.value,
                                    subcategory: '',
                                })
                            }
                        >
                            <option value="">
                                {t('discovery.filters.any.category')}
                            </option>
                            {lists.categories.map((option) => (
                                <option key={option.id} value={option.slug}>
                                    {option.name}
                                </option>
                            ))}
                        </Select>
                    </FormField>

                    {category && category.subcategories.length > 0 ? (
                        <FormField
                            label={t('discovery.filters.subcategory')}
                            id={`${idPrefix}-subcategory`}
                        >
                            <Select
                                value={draft.subcategory}
                                onChange={(event) =>
                                    set('subcategory', event.target.value)
                                }
                            >
                                <option value="">
                                    {t('discovery.filters.any.subcategory')}
                                </option>
                                {category.subcategories.map((option) => (
                                    <option key={option.id} value={option.slug}>
                                        {option.name}
                                    </option>
                                ))}
                            </Select>
                        </FormField>
                    ) : null}
                </>
            )}

            {locationLocked ? null : (
                <LocationFilter
                    className="space-y-5"
                    idPrefix={idPrefix}
                    value={{
                        division: draft.division,
                        district: draft.district,
                        upazila: draft.upazila,
                        area: draft.area,
                    }}
                    onChange={(location) =>
                        onDraftChange({ ...draft, ...location })
                    }
                    divisions={lists.divisions}
                    selected={selected}
                />
            )}

            <fieldset className="min-w-0">
                <legend className="mb-1.5 text-sm font-medium text-ink">
                    {t('discovery.filters.rent')}
                </legend>
                <div className="grid grid-cols-2 gap-3">
                    <Input
                        name="min_rent"
                        inputMode="numeric"
                        autoComplete="off"
                        aria-label={t('discovery.filters.minRent')}
                        placeholder={t('discovery.filters.minRent')}
                        value={draft.min_rent}
                        onChange={(event) =>
                            set('min_rent', sanitizeNumber(event.target.value))
                        }
                    />
                    <Input
                        name="max_rent"
                        inputMode="numeric"
                        autoComplete="off"
                        aria-label={t('discovery.filters.maxRent')}
                        placeholder={t('discovery.filters.maxRent')}
                        value={draft.max_rent}
                        onChange={(event) =>
                            set('max_rent', sanitizeNumber(event.target.value))
                        }
                    />
                </div>
            </fieldset>

            <div className="grid grid-cols-2 gap-3">
                <FormField
                    label={t('discovery.filters.bedrooms')}
                    id={`${idPrefix}-bedrooms`}
                >
                    <Select
                        value={draft.bedrooms}
                        onChange={(event) =>
                            set('bedrooms', event.target.value)
                        }
                    >
                        <option value="">
                            {t('discovery.filters.anyNumber')}
                        </option>
                        {[1, 2, 3, 4].map((count) => (
                            <option key={count} value={count}>
                                {t('discovery.filters.countOption', { count })}
                            </option>
                        ))}
                        <option value="5">
                            {t('discovery.filters.countOrMore', { count: 5 })}
                        </option>
                    </Select>
                </FormField>
                <FormField
                    label={t('discovery.filters.bathrooms')}
                    id={`${idPrefix}-bathrooms`}
                >
                    <Select
                        value={draft.bathrooms}
                        onChange={(event) =>
                            set('bathrooms', event.target.value)
                        }
                    >
                        <option value="">
                            {t('discovery.filters.anyNumber')}
                        </option>
                        {[1, 2, 3].map((count) => (
                            <option key={count} value={count}>
                                {t('discovery.filters.countOption', { count })}
                            </option>
                        ))}
                        <option value="4">
                            {t('discovery.filters.countOrMore', { count: 4 })}
                        </option>
                    </Select>
                </FormField>
            </div>

            <FormField
                label={t('discovery.filters.furnishing')}
                id={`${idPrefix}-furnishing`}
            >
                <Select
                    value={draft.furnishing}
                    onChange={(event) => set('furnishing', event.target.value)}
                >
                    <option value="">
                        {t('discovery.filters.any.furnishing')}
                    </option>
                    {lists.furnishing.map((value) => (
                        <option key={value} value={value}>
                            {t(`discovery.furnishing.${value}`)}
                        </option>
                    ))}
                </Select>
            </FormField>

            <FormField
                label={t('discovery.filters.tenantType')}
                id={`${idPrefix}-tenant`}
            >
                <Select
                    value={draft.tenant_type}
                    onChange={(event) => set('tenant_type', event.target.value)}
                >
                    <option value="">
                        {t('discovery.filters.any.tenant')}
                    </option>
                    {lists.tenantTypes.map((value) => (
                        <option key={value} value={value}>
                            {t(`discovery.tenant.${value}`)}
                        </option>
                    ))}
                </Select>
            </FormField>

            <fieldset className="min-w-0">
                <legend className="mb-1.5 text-sm font-medium text-ink">
                    {t('discovery.filters.size')}
                </legend>
                <div className="grid grid-cols-2 gap-3">
                    <Input
                        name="min_size"
                        inputMode="numeric"
                        autoComplete="off"
                        aria-label={t('discovery.filters.minSize')}
                        placeholder={t('discovery.filters.minSize')}
                        value={draft.min_size}
                        onChange={(event) =>
                            set('min_size', sanitizeNumber(event.target.value))
                        }
                    />
                    <Input
                        name="max_size"
                        inputMode="numeric"
                        autoComplete="off"
                        aria-label={t('discovery.filters.maxSize')}
                        placeholder={t('discovery.filters.maxSize')}
                        value={draft.max_size}
                        onChange={(event) =>
                            set('max_size', sanitizeNumber(event.target.value))
                        }
                    />
                </div>
            </fieldset>

            <FormField
                label={t('discovery.filters.availableFrom')}
                helper={t('discovery.filters.availableFromHelp')}
                id={`${idPrefix}-available`}
            >
                <Input
                    type="date"
                    name="available_from"
                    value={draft.available_from}
                    onChange={(event) =>
                        set('available_from', event.target.value)
                    }
                />
            </FormField>

            <FieldGroup legend={t('discovery.filters.facilities')}>
                <Checkbox
                    label={t('discovery.filters.parking')}
                    checked={draft.parking}
                    onChange={(event) => set('parking', event.target.checked)}
                />
                <Checkbox
                    label={t('discovery.filters.lift')}
                    checked={draft.lift}
                    onChange={(event) => set('lift', event.target.checked)}
                />
                <Checkbox
                    label={t('discovery.filters.verified')}
                    checked={draft.verified}
                    onChange={(event) => set('verified', event.target.checked)}
                />
            </FieldGroup>

            <div
                className="space-y-3"
                hidden={!hasCenter && !settings.map.gps_enabled}
            >
                <p className="text-sm font-medium text-ink">
                    {t('discovery.filters.nearMe')}
                </p>
                {hasCenter ? (
                    <div className="space-y-3 rounded-control border border-line bg-surface-muted p-3">
                        <FormField
                            label={t('discovery.filters.radius')}
                            id={`${idPrefix}-radius`}
                        >
                            <Select
                                value={draft.radius ?? config.defaultRadius}
                                onChange={(event) =>
                                    set('radius', Number(event.target.value))
                                }
                            >
                                {config.radiusOptions.map((km) => (
                                    <option key={km} value={km}>
                                        {t('discovery.filters.radiusOption', {
                                            km: formatDecimal(km, locale, 0),
                                        })}
                                    </option>
                                ))}
                            </Select>
                        </FormField>
                        <Button
                            variant="ghost"
                            size="sm"
                            leadingIcon={
                                <X aria-hidden="true" className="size-4" />
                            }
                            onClick={() =>
                                onDraftChange({
                                    ...draft,
                                    lat: null,
                                    lng: null,
                                    radius: null,
                                })
                            }
                        >
                            {t('discovery.filters.nearMeRemove')}
                        </Button>
                    </div>
                ) : (
                    <Button
                        variant="outline"
                        fullWidth
                        loading={geolocation.status === 'locating'}
                        leadingIcon={
                            <LocateFixed
                                aria-hidden="true"
                                className="size-5"
                            />
                        }
                        onClick={() => void nearMe()}
                    >
                        {t('discovery.filters.nearMeButton')}
                    </Button>
                )}
                {['denied', 'unavailable', 'timeout', 'unsupported'].includes(
                    geolocation.status,
                ) ? (
                    <Alert tone="warning" onDismiss={geolocation.reset}>
                        {t(`discovery.geo.${geolocation.status}`)}
                    </Alert>
                ) : null}
            </div>

            <div className="flex flex-col gap-2 sm:flex-row lg:flex-col xl:flex-row">
                <Button type="submit" fullWidth loading={busy}>
                    {submitLabel ?? t('discovery.filters.apply')}
                </Button>
                <Button variant="ghost" fullWidth onClick={onClear}>
                    {t('discovery.filters.clearAll')}
                </Button>
            </div>
        </form>
    );
}
