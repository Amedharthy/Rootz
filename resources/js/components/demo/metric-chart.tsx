import { band, bandEdges } from '@/components/demo/format';
import { type Metric, type MetricKey, type Series } from '@/types/demo';
import { type PointerEvent, useId, useState } from 'react';

const WIDTH = 600;
const HEIGHT = 100;

interface MetricChartProps {
    metric: Metric;
    labels: string[];
    values: number[];
}

/**
 * One reading over time, with its optimal range shaded.
 *
 * Each metric gets its own chart. EC and pH on one plot would need two y-axes,
 * and where two unrelated scales cross means nothing.
 */
export function MetricChart({ metric, labels, values }: MetricChartProps) {
    const clipId = `band-${useId().replace(/\W/g, '')}`;
    const [active, setActive] = useState<number | null>(null);

    if (values.length < 2) {
        return null;
    }

    const low = Math.min(...values);
    const high = Math.max(...values);
    const padding = (metric.max - metric.min) * 0.15;
    const bottom = Math.min(low, metric.min) - padding;
    const top = Math.max(high, metric.max) + padding;

    const x = (index: number) => (index / (values.length - 1)) * WIDTH;
    const y = (value: number) => HEIGHT - ((value - bottom) / (top - bottom)) * HEIGHT;
    const format = (value: number) => `${value.toFixed(metric.decimals)}${metric.unit && ` ${metric.unit}`}`;
    const isOut = (value: number) => value > metric.max || value < metric.min;

    const points = values.map((value, index) => `${x(index).toFixed(1)},${y(value).toFixed(1)}`).join(' ');
    const marked = active ?? values.length - 1;

    function onPointer(event: PointerEvent<HTMLDivElement>) {
        const box = event.currentTarget.getBoundingClientRect();
        const ratio = Math.min(1, Math.max(0, (event.clientX - box.left) / box.width));
        setActive(Math.round(ratio * (values.length - 1)));
    }

    return (
        <figure>
            <figcaption className="mb-1.5 flex flex-wrap items-baseline justify-between gap-x-3 text-sm">
                <span className="font-medium">{metric.label}</span>
                <span className="text-bone/75 tabular-nums">
                    {active === null ? (
                        `${low.toFixed(metric.decimals)} to ${format(high)}`
                    ) : (
                        <>
                            {labels[active]} · <strong className="text-bone font-semibold">{format(values[active])}</strong>
                        </>
                    )}
                </span>
            </figcaption>
            <div className="flex gap-2">
                <div aria-hidden className="text-bone/70 relative w-8 shrink-0 text-right text-xs tabular-nums">
                    {[metric.min, metric.max].map((edge, index) => (
                        <span key={edge} className="absolute right-0 -translate-y-1/2" style={{ top: `${y(edge)}%` }}>
                            {bandEdges(metric.min, metric.max)[index]}
                        </span>
                    ))}
                </div>
                <div
                    className="relative h-20 min-w-0 flex-1 touch-pan-y"
                    onPointerMove={onPointer}
                    onPointerDown={onPointer}
                    onPointerLeave={() => setActive(null)}
                >
                    <svg
                        viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
                        preserveAspectRatio="none"
                        role="img"
                        aria-label={`${metric.label}: from ${format(low)} to ${format(high)}, latest ${format(values[values.length - 1])}. Optimal ${band(metric.min, metric.max)}.`}
                        className="size-full overflow-visible"
                    >
                        <defs>
                            <clipPath id={clipId}>
                                <rect x={-5} y={-20} width={WIDTH + 10} height={y(metric.max) + 20} />
                                <rect x={-5} y={y(metric.min)} width={WIDTH + 10} height={HEIGHT} />
                            </clipPath>
                        </defs>
                        <rect x={0} y={y(metric.max)} width={WIDTH} height={y(metric.min) - y(metric.max)} fill="var(--color-bone)" opacity={0.08} />
                        <polyline
                            points={points}
                            fill="none"
                            stroke="var(--color-tech)"
                            strokeWidth={2}
                            strokeLinejoin="round"
                            vectorEffect="non-scaling-stroke"
                        />
                        {/* The same line again, showing only where it leaves the range. */}
                        <polyline
                            points={points}
                            fill="none"
                            stroke="var(--color-amber)"
                            strokeWidth={2.5}
                            strokeLinejoin="round"
                            vectorEffect="non-scaling-stroke"
                            clipPath={`url(#${clipId})`}
                        />
                    </svg>
                    {active !== null && (
                        <span aria-hidden className="bg-bone/40 absolute inset-y-0 w-px" style={{ left: `${(x(active) / WIDTH) * 100}%` }} />
                    )}
                    <span
                        aria-hidden
                        className={`border-forest absolute size-2.5 -translate-1/2 rounded-full border-2 ${isOut(values[marked]) ? 'bg-amber' : 'bg-tech'}`}
                        style={{ left: `${(x(marked) / WIDTH) * 100}%`, top: `${y(values[marked])}%` }}
                    />
                </div>
            </div>
        </figure>
    );
}

interface MetricChartsProps {
    metrics: Metric[];
    keys: MetricKey[];
    series: Series;
    /** What the right edge of the time axis is called. */
    endLabel?: string;
}

/** Charts stacked over one shared time axis. */
export function MetricCharts({ metrics, keys, series, endLabel }: MetricChartsProps) {
    return (
        <div className="flex flex-col gap-5">
            {keys.map((key) => {
                const metric = metrics.find((candidate) => candidate.key === key);

                return metric && <MetricChart key={key} metric={metric} labels={series.labels} values={series.values[key]} />;
            })}
            <div aria-hidden className="text-bone/70 -mt-2 flex justify-between pl-10 text-xs tabular-nums">
                <span>{series.labels[0]}</span>
                <span>{endLabel ?? series.labels[series.labels.length - 1]}</span>
            </div>
        </div>
    );
}

/** The same numbers as text, for anyone who cannot read them off a line. */
export function ReadingsTable({ metrics, series }: { metrics: Metric[]; series: Series }) {
    return (
        <details className="text-sm">
            <summary className="text-bone/80 hover:text-bone flex min-h-11 w-fit cursor-pointer items-center underline underline-offset-4">
                Show readings as a table
            </summary>
            <div className="border-bone/12 max-h-72 overflow-auto rounded-xl border">
                <table className="w-full tabular-nums">
                    <thead className="bg-forest-deep sticky top-0 text-left">
                        <tr>
                            <th className="px-3 py-2 font-medium">Time</th>
                            {metrics.map((metric) => (
                                <th key={metric.key} className="px-3 py-2 font-medium whitespace-nowrap">
                                    {metric.label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {series.labels
                            .map((label, index) => (
                                <tr key={label} className="border-bone/10 border-t">
                                    <th className="px-3 py-1.5 text-left font-normal whitespace-nowrap">{label}</th>
                                    {metrics.map((metric) => (
                                        <td key={metric.key} className="px-3 py-1.5">
                                            {series.values[metric.key][index].toFixed(metric.decimals)}
                                        </td>
                                    ))}
                                </tr>
                            ))
                            .reverse()}
                    </tbody>
                </table>
            </div>
        </details>
    );
}
