import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import type { AnalyticsRange } from '@/types/analytics';

export type RangeSelectorProps = {
    value: AnalyticsRange;
    options: readonly AnalyticsRange[];
    onChange: (range: AnalyticsRange) => void;
    disabled?: boolean;
};

/**
 * Segmented control for the date range. Each segment is a button with
 * `aria-pressed`; 44px high targets, visible focus from the global ring.
 */
export function RangeSelector({
    value,
    options,
    onChange,
    disabled = false,
}: RangeSelectorProps) {
    const t = useT();

    return (
        <div
            role="group"
            aria-label={t('analytics.range.label')}
            className="inline-flex rounded-control border border-line-strong bg-surface p-1"
        >
            {options.map((range) => {
                const selected = range === value;

                return (
                    <button
                        key={range}
                        type="button"
                        aria-pressed={selected}
                        disabled={disabled}
                        onClick={() => {
                            if (!selected) {
                                onChange(range);
                            }
                        }}
                        className={cn(
                            'inline-flex min-h-11 min-w-20 items-center justify-center rounded-[calc(var(--radius-control)-2px)] px-4 text-base font-semibold transition-colors motion-reduce:transition-none',
                            selected
                                ? 'bg-brand-700 text-white'
                                : 'text-ink-muted hover:bg-surface-sunken hover:text-ink',
                            'disabled:cursor-wait',
                        )}
                    >
                        {t('analytics.range.days', {
                            count: range,
                        })}
                    </button>
                );
            })}
        </div>
    );
}
