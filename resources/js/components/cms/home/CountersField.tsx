import { ReorderButtons } from '@/components/catalog/ReorderButtons';
import { Card, CardBody, Checkbox, FormField, Input } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { moveItem } from '@/lib/cms';
import { formatNumber, localizeDigits } from '@/lib/format';
import type { CounterSource, EditorCounter } from '@/types/home';
import { BilingualField } from './BilingualField';

/** Order, wording and visibility of the live numbers, each with its value right now. */
export function CountersField({
    counters,
    minimum,
    range,
    totals,
    errors,
    onCounters,
    onMinimum,
}: {
    counters: EditorCounter[];
    minimum: string;
    range: [number, number];
    totals: Partial<Record<CounterSource, number>>;
    errors: Record<string, string>;
    onCounters: (counters: EditorCounter[]) => void;
    onMinimum: (minimum: string) => void;
}) {
    const t = useT();
    const { locale } = useLocale();

    const change = (position: number, patch: Partial<EditorCounter>) =>
        onCounters(
            counters.map((counter, i) =>
                i === position ? { ...counter, ...patch } : counter,
            ),
        );

    return (
        <Card as="section" aria-labelledby="home-counters-title">
            <CardBody className="space-y-4">
                <h2
                    id="home-counters-title"
                    className="text-xl font-semibold text-ink"
                >
                    {t('home.admin.counters')}
                </h2>
                <p className="text-base text-ink-muted">
                    {t('home.admin.countersHint')}
                </p>
                {errors.counters ? (
                    <p
                        id="home-counters"
                        role="alert"
                        className="text-sm font-medium text-danger-fg"
                    >
                        {localizeDigits(errors.counters, locale)}
                    </p>
                ) : null}
                <FormField
                    id="home-minimum"
                    label={t('home.admin.minimum')}
                    helper={t('home.admin.range', {
                        min: range[0],
                        max: range[1],
                    })}
                    error={errors.minimum}
                    required
                    className="max-w-xs"
                >
                    <Input
                        type="number"
                        min={range[0]}
                        max={range[1]}
                        value={minimum}
                        onChange={(event) => onMinimum(event.target.value)}
                    />
                </FormField>
                <ol className="space-y-4">
                    {counters.map((counter, position) => {
                        const name = t(`home.admin.counter.${counter.source}`);
                        const total = totals[counter.source] ?? 0;
                        const low = total < Math.max(1, Number(minimum) || 1);

                        return (
                            <li
                                key={counter.source}
                                className="space-y-4 rounded-card border border-line bg-surface-muted p-4"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <div>
                                        <h3 className="text-base font-semibold text-ink">
                                            {name}
                                        </h3>
                                        <p className="text-sm text-ink-muted">
                                            {t(
                                                low
                                                    ? 'home.admin.counterLow'
                                                    : 'home.admin.counterNow',
                                                {
                                                    count: formatNumber(
                                                        total,
                                                        locale,
                                                    ),
                                                },
                                            )}
                                        </p>
                                    </div>
                                    <ReorderButtons
                                        name={name}
                                        disableUp={position === 0}
                                        disableDown={
                                            position === counters.length - 1
                                        }
                                        onMove={(direction) =>
                                            onCounters(
                                                moveItem(
                                                    counters,
                                                    position,
                                                    direction === 'up' ? -1 : 1,
                                                ),
                                            )
                                        }
                                    />
                                </div>
                                <BilingualField
                                    name={`counters.${position}.label`}
                                    label={t('home.admin.counterLabel')}
                                    value={counter.label}
                                    errors={errors}
                                    maxLength={40}
                                    required
                                    onChange={(label) =>
                                        change(position, { label })
                                    }
                                />
                                <Checkbox
                                    checked={counter.visible}
                                    onChange={(event) =>
                                        change(position, {
                                            visible: event.target.checked,
                                        })
                                    }
                                    label={t('home.admin.counterVisible')}
                                />
                            </li>
                        );
                    })}
                </ol>
            </CardBody>
        </Card>
    );
}
