import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import { POI_GROUPS, POI_GROUP_IDS } from './poiGroups';
import type { PoiGroupId } from './poiGroups';

export type PoiChipsProps = {
    value: PoiGroupId | null;
    onChange: (group: PoiGroupId | null) => void;
};

/** One row of kinds of place; choosing the active one again switches it off. */
export function PoiChips({ value, onChange }: PoiChipsProps) {
    const t = useT();

    return (
        <div
            role="group"
            aria-label={t('map.poi.title')}
            className="pointer-events-auto -m-1 flex [scrollbar-width:none] gap-2 overflow-x-auto p-1"
        >
            {POI_GROUP_IDS.map((id) => {
                const { icon: Icon, color } = POI_GROUPS[id];
                const active = id === value;

                return (
                    <button
                        key={id}
                        type="button"
                        aria-pressed={active}
                        onClick={() => onChange(active ? null : id)}
                        className={cn(
                            'inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-pill border px-3 text-sm font-semibold whitespace-nowrap shadow-card',
                            active
                                ? 'border-brand-700 bg-brand-700 text-white'
                                : 'border-line bg-surface text-ink hover:bg-surface-sunken',
                        )}
                    >
                        <Icon
                            aria-hidden="true"
                            className="size-4"
                            style={active ? undefined : { color }}
                        />
                        {t(`map.poi.group.${id}`)}
                    </button>
                );
            })}
        </div>
    );
}
