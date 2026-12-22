import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { FormField, Select } from '@/components/ui';
import type { ReferenceKind, ReferenceRow } from './useReference';
import { useReferenceRows } from './useReference';
import type { Option, SelectedFilters } from '@/types/discovery';

export type LocationLevel = 'division' | 'district' | 'upazila' | 'area';

export type LocationValue = {
    division: number | null;
    district: number | null;
    upazila: number | null;
    area: number | null;
};

export type LocationFilterProps = {
    value: LocationValue;
    onChange: (value: LocationValue) => void;
    /** Top level list (server provided). */
    divisions: Option[];
    /** Names of the current selection, shown while child lists load. */
    selected?: SelectedFilters;
    /** How deep the cascade goes (default: all four levels). */
    levels?: LocationLevel[];
    idPrefix: string;
    disabled?: boolean;
    className?: string;
};

const ALL_LEVELS: LocationLevel[] = ['division', 'district', 'upazila', 'area'];

const EMPTY: LocationValue = {
    division: null,
    district: null,
    upazila: null,
    area: null,
};

/**
 * Division > district > upazila > area cascade. Child lists come from the
 * `/reference/*` JSON contract (see `useReference`); picking a parent clears
 * every child. Each select shows loading and error ("try again") states and
 * falls back to the already known name of the current selection.
 * Deliberately self-contained so the shared catalog cascade can replace it.
 */
export function LocationFilter({
    value,
    onChange,
    divisions,
    selected,
    levels = ALL_LEVELS,
    idPrefix,
    disabled,
    className,
}: LocationFilterProps) {
    const t = useT();
    const { locale } = useLocale();
    const districts = useReferenceRows('district', value.division);
    const upazilas = useReferenceRows(
        'upazila',
        levels.includes('upazila') ? value.district : null,
    );
    const areas = useReferenceRows(
        'area',
        levels.includes('area') ? value.upazila : null,
    );

    const name = (row: ReferenceRow) =>
        (locale === 'en' ? row.name_en : row.name_bn) ||
        row.name_en ||
        row.name_bn;

    const change = (level: LocationLevel, raw: string) => {
        const id = raw === '' ? null : Number(raw);
        const next: LocationValue = { ...EMPTY, ...value };
        const order = ALL_LEVELS;

        next[level] = id;
        order.slice(order.indexOf(level) + 1).forEach((child) => {
            next[child] = null;
        });

        onChange(next);
    };

    const lists: Record<
        ReferenceKind,
        { state: ReturnType<typeof useReferenceRows> }
    > = {
        district: { state: districts },
        upazila: { state: upazilas },
        area: { state: areas },
    };

    const renderLevel = (level: LocationLevel) => {
        const current = value[level];
        const parentChosen =
            level === 'division' ||
            value[ALL_LEVELS[ALL_LEVELS.indexOf(level) - 1]] !== null;
        const state = level === 'division' ? null : lists[level].state;
        const options: Option[] =
            level === 'division'
                ? divisions
                : (state?.rows ?? []).map((row) => ({
                      id: row.id,
                      slug: row.slug,
                      name: name(row),
                  }));
        const knownName = selected?.[level]?.name;
        const missingCurrent =
            current !== null &&
            !options.some((option) => option.id === current) &&
            knownName !== undefined;
        const loading = state?.status === 'loading';
        const failed = state?.status === 'error';

        return (
            <FormField
                key={level}
                label={t(`discovery.filters.${level}`)}
                id={`${idPrefix}-${level}`}
                error={
                    failed ? (
                        <>
                            {t('discovery.filters.loadError')}{' '}
                            <button
                                type="button"
                                onClick={state?.retry}
                                className="font-semibold underline underline-offset-2"
                            >
                                {t('common.retry')}
                            </button>
                        </>
                    ) : undefined
                }
            >
                <Select
                    value={current ?? ''}
                    disabled={disabled || !parentChosen || loading}
                    onChange={(event) => change(level, event.target.value)}
                >
                    <option value="">
                        {loading
                            ? t('common.loading')
                            : t(`discovery.filters.any.${level}`)}
                    </option>
                    {missingCurrent ? (
                        <option value={current}>{knownName}</option>
                    ) : null}
                    {options.map((option) => (
                        <option key={option.id} value={option.id}>
                            {option.name}
                        </option>
                    ))}
                </Select>
            </FormField>
        );
    };

    return (
        <div className={className}>
            {levels.map((level) => renderLevel(level))}
        </div>
    );
}
