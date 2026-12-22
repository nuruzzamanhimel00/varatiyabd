import { useCallback } from 'react';
import { Button, FormField, Select, Spinner } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import {
    areas,
    cities,
    districts,
    divisions,
    upazilas,
} from '@/routes/reference';
import { localizedName } from './types';
import type { ReferenceRow } from './types';
import { useReferenceList } from './useReferenceList';
import type { ReferenceList } from './useReferenceList';

/** Selected ids; `null` means "nothing chosen at that level". */
export type LocationCascadeValue = {
    division_id: number | null;
    district_id: number | null;
    /** Only used when `showCity` is on. */
    city_id: number | null;
    upazila_id: number | null;
    area_id: number | null;
};

export type CascadeLevel = 'division' | 'district' | 'upazila' | 'area';

export const emptyLocation: LocationCascadeValue = {
    division_id: null,
    district_id: null,
    city_id: null,
    upazila_id: null,
    area_id: null,
};

export type LocationCascadeProps = {
    /** Controlled selection. Start from `emptyLocation`. */
    value: LocationCascadeValue;
    /**
     * Receives the whole next value. Changing a level clears every deeper
     * level, so the object is always a consistent chain.
     */
    onChange: (next: LocationCascadeValue) => void;
    /** Mark levels up to `minLevel` as required (label asterisk + `required`). */
    required?: boolean;
    /** Deepest level that must be chosen when `required` (default `district`). */
    minLevel?: CascadeLevel;
    /** Deepest level that is shown at all (default `area`). */
    maxLevel?: CascadeLevel;
    /** Also show the optional City select between district and upazila. */
    showCity?: boolean;
    /** Server validation messages keyed like the value (`district_id`, ...). */
    errors?: Partial<Record<keyof LocationCascadeValue, string>>;
    disabled?: boolean;
    /** Lay the selects out in a single column even on wide screens. */
    stacked?: boolean;
    className?: string;
};

const levelOrder: CascadeLevel[] = ['division', 'district', 'upazila', 'area'];

const rank = (level: CascadeLevel) => levelOrder.indexOf(level);

/**
 * Cascading Division > District > (City) > Upazila/Thana > Area selects fed by
 * the public `reference.*` endpoints (cached server side). Labels follow the
 * active locale. Every select has a visible label and shows loading, empty
 * and error (with retry) states. Deeper selects stay disabled until their
 * parent is chosen.
 *
 *   const [place, setPlace] = useState(emptyLocation);
 *   <LocationCascade value={place} onChange={setPlace} required minLevel="upazila" />
 */
export function LocationCascade({
    value,
    onChange,
    required = false,
    minLevel = 'district',
    maxLevel = 'area',
    showCity = false,
    errors = {},
    disabled = false,
    stacked = false,
    className,
}: LocationCascadeProps) {
    const t = useT();
    const { locale } = useLocale();

    const divisionList = useReferenceList<ReferenceRow>(divisions.url());
    const districtList = useReferenceList<ReferenceRow>(
        value.division_id === null
            ? null
            : districts.url({ query: { division_id: value.division_id } }),
    );
    const cityList = useReferenceList<ReferenceRow>(
        showCity && value.district_id !== null
            ? cities.url({ query: { district_id: value.district_id } })
            : null,
    );
    const upazilaList = useReferenceList<ReferenceRow>(
        value.district_id === null
            ? null
            : upazilas.url({ query: { district_id: value.district_id } }),
    );
    const areaList = useReferenceList<ReferenceRow>(
        value.upazila_id === null
            ? null
            : areas.url({ query: { upazila_id: value.upazila_id } }),
    );

    const change = useCallback(
        (level: CascadeLevel | 'city', raw: string) => {
            const id = raw === '' ? null : Number(raw);

            switch (level) {
                case 'division':
                    onChange({ ...emptyLocation, division_id: id });
                    break;
                case 'district':
                    onChange({
                        ...emptyLocation,
                        division_id: value.division_id,
                        district_id: id,
                    });
                    break;
                case 'city':
                    onChange({ ...value, city_id: id });
                    break;
                case 'upazila':
                    onChange({ ...value, upazila_id: id, area_id: null });
                    break;
                case 'area':
                    onChange({ ...value, area_id: id });
                    break;
            }
        },
        [onChange, value],
    );

    const visible = (level: CascadeLevel) => rank(level) <= rank(maxLevel);
    const isRequired = (level: CascadeLevel) =>
        required && rank(level) <= rank(minLevel);

    const fields: Array<{
        level: CascadeLevel | 'city';
        field: keyof LocationCascadeValue;
        list: ReferenceList<ReferenceRow>;
        parentChosen: boolean;
        show: boolean;
        required: boolean;
    }> = [
        {
            level: 'division',
            field: 'division_id',
            list: divisionList,
            parentChosen: true,
            show: visible('division'),
            required: isRequired('division'),
        },
        {
            level: 'district',
            field: 'district_id',
            list: districtList,
            parentChosen: value.division_id !== null,
            show: visible('district'),
            required: isRequired('district'),
        },
        {
            level: 'city',
            field: 'city_id',
            list: cityList,
            parentChosen: value.district_id !== null,
            show: showCity && visible('district'),
            required: false,
        },
        {
            level: 'upazila',
            field: 'upazila_id',
            list: upazilaList,
            parentChosen: value.district_id !== null,
            show: visible('upazila'),
            required: isRequired('upazila'),
        },
        {
            level: 'area',
            field: 'area_id',
            list: areaList,
            parentChosen: value.upazila_id !== null,
            show: visible('area'),
            required: isRequired('area'),
        },
    ];

    return (
        <div
            className={cn(
                'grid gap-4',
                !stacked && 'sm:grid-cols-2',
                className,
            )}
        >
            {fields
                .filter((entry) => entry.show)
                .map(({ level, field, list, parentChosen, required: need }) => {
                    const { options, status, retry } = list;
                    const current = value[field];
                    const loading = status === 'loading';
                    const empty =
                        parentChosen &&
                        status === 'ready' &&
                        options.length === 0;
                    const failed = status === 'error';
                    const message = errors[field];

                    return (
                        <div key={level} className="space-y-1.5">
                            <FormField
                                label={t(`catalog.cascade.${level}`)}
                                required={need}
                                error={message}
                                helper={
                                    empty
                                        ? t('catalog.cascade.empty')
                                        : undefined
                                }
                            >
                                {(controlProps) => (
                                    <div className="relative">
                                        <Select
                                            {...controlProps}
                                            name={field}
                                            value={
                                                current === null
                                                    ? ''
                                                    : String(current)
                                            }
                                            invalid={Boolean(message) || failed}
                                            aria-busy={loading || undefined}
                                            disabled={
                                                disabled ||
                                                !parentChosen ||
                                                loading ||
                                                failed ||
                                                empty
                                            }
                                            onChange={(event) =>
                                                change(
                                                    level,
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                {loading
                                                    ? t('common.loading')
                                                    : t(
                                                          `catalog.cascade.${level}Placeholder`,
                                                      )}
                                            </option>
                                            {options.map((option) => (
                                                <option
                                                    key={option.id}
                                                    value={option.id}
                                                >
                                                    {localizedName(
                                                        option,
                                                        locale,
                                                    )}
                                                </option>
                                            ))}
                                        </Select>
                                        {loading ? (
                                            <span className="pointer-events-none absolute top-1/2 right-10 -translate-y-1/2">
                                                <Spinner
                                                    size="sm"
                                                    label={false}
                                                />
                                            </span>
                                        ) : null}
                                    </div>
                                )}
                            </FormField>
                            {failed ? (
                                <div
                                    role="alert"
                                    className="flex flex-wrap items-center gap-2 text-sm text-danger-fg"
                                >
                                    <span>{t('catalog.cascade.error')}</span>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={retry}
                                    >
                                        {t('common.retry')}
                                    </Button>
                                </div>
                            ) : null}
                        </div>
                    );
                })}
        </div>
    );
}
