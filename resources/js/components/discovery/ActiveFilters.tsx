import { X } from 'lucide-react';
import { useT } from '@/hooks/useT';
import type { FilterChip } from './filterParams';

export type ActiveFiltersProps = {
    chips: FilterChip[];
    onRemove: (chip: FilterChip) => void;
    onClearAll: () => void;
};

/**
 * Removable chips for the active filters plus "clear all". Each remove button
 * names the filter it removes; the 44px target sits around the visible chip.
 */
export function ActiveFilters({
    chips,
    onRemove,
    onClearAll,
}: ActiveFiltersProps) {
    const t = useT();

    if (chips.length === 0) {
        return null;
    }

    return (
        <section aria-label={t('discovery.activeFilters')}>
            <ul className="flex flex-wrap items-center gap-2">
                {chips.map((chip) => (
                    <li key={chip.key}>
                        <span className="inline-flex min-h-11 items-center gap-1 rounded-pill border border-brand-200 bg-brand-50 pr-0 pl-3.5 text-sm font-medium text-brand-800">
                            {chip.label}
                            <button
                                type="button"
                                onClick={() => onRemove(chip)}
                                aria-label={t('discovery.removeFilter', {
                                    filter: chip.label,
                                })}
                                className="inline-flex size-11 items-center justify-center rounded-full hover:bg-brand-100"
                            >
                                <X aria-hidden="true" className="size-4" />
                            </button>
                        </span>
                    </li>
                ))}
                <li>
                    <button
                        type="button"
                        onClick={onClearAll}
                        className="inline-flex min-h-11 items-center rounded-pill px-3 text-sm font-semibold text-brand-700 underline underline-offset-4 hover:text-brand-800"
                    >
                        {t('discovery.filters.clearAll')}
                    </button>
                </li>
            </ul>
        </section>
    );
}
