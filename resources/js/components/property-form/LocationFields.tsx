import { useState } from 'react';
import { FormField } from '@/components/ui/FormField';
import { Select } from '@/components/ui/Select';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import type { LocationLists, ReferenceRow } from '@/types/seller-property';
import { pickName } from './form-helpers';

export type LocationValues = {
    division_id: string;
    district_id: string;
    upazila_id: string;
    area_id: string;
};

export type LocationFieldsProps = {
    values: LocationValues;
    /** Option lists for the values selected on load (the server sends these). */
    initial: LocationLists;
    errors: Partial<Record<keyof LocationValues, string>>;
    onChange: (patch: Partial<LocationValues>) => void;
    disabled?: boolean;
};

type Level = keyof LocationLists;

const CHILD_ENDPOINT: Record<
    Exclude<Level, 'divisions'>,
    { path: string; param: string }
> = {
    districts: { path: '/reference/districts', param: 'division_id' },
    upazilas: { path: '/reference/upazilas', param: 'district_id' },
    areas: { path: '/reference/areas', param: 'upazila_id' },
};

async function fetchRows(
    level: Exclude<Level, 'divisions'>,
    parentId: string,
): Promise<ReferenceRow[]> {
    const { path, param } = CHILD_ENDPOINT[level];
    const response = await fetch(
        `${path}?${param}=${encodeURIComponent(parentId)}`,
        { headers: { Accept: 'application/json' }, credentials: 'same-origin' },
    );

    if (!response.ok) {
        throw new Error(`Failed to load ${level}`);
    }

    const body: unknown = await response.json();
    const rows = Array.isArray(body)
        ? body
        : ((body as { data?: unknown }).data ?? []);

    return rows as ReferenceRow[];
}

/**
 * Division > District > Upazila > Area cascade. Kept deliberately small and
 * free of app state so it can be swapped for the shared catalog
 * `LocationCascade` later: same props in, `onChange(patch)` out. Child lists
 * come from `GET /reference/{districts,upazilas,areas}`.
 */
export function LocationFields({
    values,
    initial,
    errors,
    onChange,
    disabled,
}: LocationFieldsProps) {
    const t = useT();
    const { locale } = useLocale();
    const [lists, setLists] = useState<LocationLists>(initial);
    const [loading, setLoading] = useState<Level | null>(null);
    const [failed, setFailed] = useState<Level | null>(null);

    async function load(
        level: Exclude<Level, 'divisions'>,
        parentId: string,
    ): Promise<void> {
        setFailed(null);
        setLoading(level);

        try {
            const rows = await fetchRows(level, parentId);
            setLists((current) => ({ ...current, [level]: rows }));
        } catch {
            setFailed(level);
        } finally {
            setLoading(null);
        }
    }

    function pick(level: Level, id: string): void {
        if (level === 'divisions') {
            onChange({
                division_id: id,
                district_id: '',
                upazila_id: '',
                area_id: '',
            });
            setLists((current) => ({
                ...current,
                districts: [],
                upazilas: [],
                areas: [],
            }));

            if (id !== '') {
                void load('districts', id);
            }

            return;
        }

        if (level === 'districts') {
            onChange({ district_id: id, upazila_id: '', area_id: '' });
            setLists((current) => ({ ...current, upazilas: [], areas: [] }));

            if (id !== '') {
                void load('upazilas', id);
            }

            return;
        }

        if (level === 'upazilas') {
            onChange({ upazila_id: id, area_id: '' });
            setLists((current) => ({ ...current, areas: [] }));

            if (id !== '') {
                void load('areas', id);
            }

            return;
        }

        onChange({ area_id: id });
    }

    const fields: Array<{
        level: Level;
        name: keyof LocationValues;
        label: string;
        parent: string;
        required: boolean;
    }> = [
        {
            level: 'divisions',
            name: 'division_id',
            label: t('properties.location.division'),
            parent: 'ok',
            required: true,
        },
        {
            level: 'districts',
            name: 'district_id',
            label: t('properties.location.district'),
            parent: values.division_id,
            required: true,
        },
        {
            level: 'upazilas',
            name: 'upazila_id',
            label: t('properties.location.upazila'),
            parent: values.district_id,
            required: false,
        },
        {
            level: 'areas',
            name: 'area_id',
            label: t('properties.location.area'),
            parent: values.upazila_id,
            required: false,
        },
    ];

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            {fields.map((field) => {
                const rows = lists[field.level];
                const waiting = loading === field.level;

                return (
                    <FormField
                        key={field.name}
                        label={field.label}
                        required={field.required}
                        optional={!field.required}
                        error={
                            errors[field.name] ??
                            (failed === field.level
                                ? t('properties.location.loadFailed')
                                : undefined)
                        }
                        helper={waiting ? t('common.loading') : undefined}
                    >
                        <Select
                            name={field.name}
                            value={values[field.name]}
                            disabled={
                                disabled || field.parent === '' || waiting
                            }
                            onChange={(event) =>
                                pick(field.level, event.target.value)
                            }
                        >
                            <option value="">
                                {t('properties.location.choose')}
                            </option>
                            {rows.map((row) => (
                                <option key={row.id} value={row.id}>
                                    {pickName(row, locale)}
                                </option>
                            ))}
                        </Select>
                    </FormField>
                );
            })}
        </div>
    );
}
