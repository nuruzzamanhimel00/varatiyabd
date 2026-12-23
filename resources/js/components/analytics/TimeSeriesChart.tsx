import { useId, useMemo, useState } from 'react';
import type { KeyboardEvent, PointerEvent } from 'react';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatDay, niceMax } from '@/lib/chart';
import { formatNumber } from '@/lib/format';
import type { AnalyticsPoint } from '@/types/analytics';

export type TimeSeriesChartProps = {
    /** Chart heading, also the accessible name. */
    title: string;
    /** What one unit is, e.g. "views"; used in the value read-out. */
    unit: string;
    points: AnalyticsPoint[];
    /** Line colour (a hex that holds 3:1 against white). */
    color: string;
};

const WIDTH = 600;
const HEIGHT = 160;
const GRID_LINES = 3;

/**
 * Daily line chart as an inline SVG. The plot has no text in it (the SVG is
 * stretched), so values, dates and the max live in HTML around it.
 *
 * Reading values: hover or drag across the plot, tap it on touch screens, or
 * focus it and use the arrow keys / Home / End (it is a slider). The chosen
 * day shows in the read-out above the plot. A visually hidden table lists
 * every day for screen readers.
 */
export function TimeSeriesChart({
    title,
    unit,
    points,
    color,
}: TimeSeriesChartProps) {
    const t = useT();
    const { locale } = useLocale();
    const headingId = useId();
    const [active, setActive] = useState<number | null>(null);

    const { total, peakIndex, max, path, area } = useMemo(() => {
        const values = points.map((point) => point.value);
        const peak = Math.max(0, ...values);
        const ceiling = niceMax(peak);
        const step = points.length > 1 ? WIDTH / (points.length - 1) : 0;
        const coords = values.map(
            (value, index) =>
                [index * step, HEIGHT - (value / ceiling) * HEIGHT] as const,
        );
        const line = coords
            .map(
                ([x, y], index) =>
                    `${index === 0 ? 'M' : 'L'}${x.toFixed(2)} ${y.toFixed(2)}`,
            )
            .join(' ');

        return {
            total: values.reduce((sum, value) => sum + value, 0),
            peakIndex: peak === 0 ? -1 : values.indexOf(peak),
            max: ceiling,
            path: line,
            area: coords.length
                ? `${line} L${WIDTH} ${HEIGHT} L0 ${HEIGHT} Z`
                : '',
        };
    }, [points]);

    const last = points.length - 1;
    const n = (value: number) => formatNumber(value, locale);
    const xPercent = (index: number) => (last > 0 ? (index / last) * 100 : 50);
    const yPercent = (value: number) => 100 - (value / max) * 100;

    function indexFromPointer(event: PointerEvent<HTMLDivElement>): number {
        const box = event.currentTarget.getBoundingClientRect();
        const ratio =
            box.width > 0 ? (event.clientX - box.left) / box.width : 0;

        return Math.min(last, Math.max(0, Math.round(ratio * last)));
    }

    function onKeyDown(event: KeyboardEvent<HTMLDivElement>): void {
        const current = active ?? last;
        const moves: Record<string, number> = {
            ArrowLeft: Math.max(0, current - 1),
            ArrowDown: Math.max(0, current - 1),
            ArrowRight: Math.min(last, current + 1),
            ArrowUp: Math.min(last, current + 1),
            Home: 0,
            End: last,
            PageDown: Math.max(0, current - 7),
            PageUp: Math.min(last, current + 7),
        };

        if (event.key === 'Escape') {
            setActive(null);

            return;
        }

        if (event.key in moves) {
            event.preventDefault();
            setActive(moves[event.key]);
        }
    }

    const activePoint = active === null ? null : points[active];
    const valueText = (point: AnalyticsPoint) =>
        t('analytics.chart.value', {
            date: formatDay(point.date, locale, true),
            value: n(point.value),
            unit,
        });

    const readout = activePoint
        ? valueText(activePoint)
        : t('analytics.chart.summary', {
              total: n(total),
              unit,
              peak:
                  peakIndex >= 0
                      ? t('analytics.chart.peak', {
                            value: n(points[peakIndex].value),
                            date: formatDay(points[peakIndex].date, locale),
                        })
                      : t('analytics.chart.noPeak'),
          });

    return (
        <figure className="space-y-2" aria-labelledby={headingId}>
            <figcaption>
                <h3 id={headingId} className="text-base font-bold text-ink">
                    {title}
                </h3>
                <p
                    className="min-h-12 text-sm text-ink-muted sm:min-h-6"
                    aria-hidden="true"
                >
                    {readout}
                </p>
            </figcaption>

            <div className="flex gap-2">
                <div
                    aria-hidden="true"
                    className="flex w-8 shrink-0 flex-col justify-between pb-0.5 text-right text-xs text-ink-muted tabular-nums"
                >
                    <span>{n(max)}</span>
                    <span>{n(0)}</span>
                </div>
                <div
                    role="slider"
                    tabIndex={0}
                    aria-label={title}
                    aria-orientation="horizontal"
                    aria-valuemin={0}
                    aria-valuemax={Math.max(0, last)}
                    aria-valuenow={active ?? last}
                    aria-valuetext={valueText(
                        points[active ?? last] ?? { date: '', value: 0 },
                    )}
                    onKeyDown={onKeyDown}
                    onBlur={() => setActive(null)}
                    onPointerDown={(event) =>
                        setActive(indexFromPointer(event))
                    }
                    onPointerMove={(event) => {
                        if (
                            event.pointerType === 'mouse' ||
                            event.buttons > 0
                        ) {
                            setActive(indexFromPointer(event));
                        }
                    }}
                    onPointerLeave={(event) => {
                        if (event.pointerType === 'mouse') {
                            setActive(null);
                        }
                    }}
                    className="relative h-40 min-w-0 flex-1 cursor-crosshair touch-pan-y rounded-control select-none"
                >
                    <svg
                        viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
                        preserveAspectRatio="none"
                        aria-hidden="true"
                        focusable="false"
                        className="absolute inset-0 size-full overflow-visible"
                    >
                        {Array.from({ length: GRID_LINES + 1 }, (_, index) => (
                            <line
                                key={index}
                                x1={0}
                                x2={WIDTH}
                                y1={(HEIGHT / GRID_LINES) * index}
                                y2={(HEIGHT / GRID_LINES) * index}
                                stroke="var(--color-line)"
                                strokeWidth={1}
                                vectorEffect="non-scaling-stroke"
                            />
                        ))}
                        <path d={area} fill={color} fillOpacity={0.12} />
                        <path
                            d={path}
                            fill="none"
                            stroke={color}
                            strokeWidth={2}
                            strokeLinejoin="round"
                            strokeLinecap="round"
                            vectorEffect="non-scaling-stroke"
                        />
                    </svg>
                    {activePoint ? (
                        <>
                            <span
                                aria-hidden="true"
                                className="absolute inset-y-0 w-px bg-ink-muted"
                                style={{ left: `${xPercent(active ?? 0)}%` }}
                            />
                            <span
                                aria-hidden="true"
                                className="absolute size-3 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-surface"
                                style={{
                                    left: `${xPercent(active ?? 0)}%`,
                                    top: `${yPercent(activePoint.value)}%`,
                                    backgroundColor: color,
                                }}
                            />
                        </>
                    ) : null}
                </div>
            </div>

            <div
                aria-hidden="true"
                className="flex justify-between pl-10 text-xs text-ink-muted"
            >
                <span>
                    {points[0] ? formatDay(points[0].date, locale) : ''}
                </span>
                <span>
                    {points[last] ? formatDay(points[last].date, locale) : ''}
                </span>
            </div>

            <table className="sr-only">
                <caption>{title}</caption>
                <thead>
                    <tr>
                        <th scope="col">{t('analytics.chart.date')}</th>
                        <th scope="col">{unit}</th>
                    </tr>
                </thead>
                <tbody>
                    {points.map((point) => (
                        <tr key={point.date}>
                            <th scope="row">
                                {formatDay(point.date, locale, true)}
                            </th>
                            <td>{n(point.value)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </figure>
    );
}
