import BatchList from '@/components/demo/batch-list';
import DemoShell from '@/components/demo/demo-shell';
import { band } from '@/components/demo/format';
import { MetricCharts, ReadingsTable } from '@/components/demo/metric-chart';
import { Fact, Panel, PanelTitle, primaryButton, ProgressBar, secondaryButton } from '@/components/demo/ui';
import { useDrift } from '@/components/demo/use-drift';
import { cn } from '@/lib/utils';
import { type FarmAlert, type Metric, type MetricKey, type ZoneOverview } from '@/types/demo';
import { Link, router } from '@inertiajs/react';
import { Camera, Check, CloudRain, Droplets, FlaskConical, type LucideIcon, Thermometer, TriangleAlert, Waves, Zap } from 'lucide-react';
import { useEffect, useState } from 'react';

interface OverviewProps {
    farm: string;
    metrics: Metric[];
    alert: FarmAlert | null;
    zones: ZoneOverview[];
}

const ICONS: Record<MetricKey, LucideIcon> = {
    ec: Zap,
    ph: FlaskConical,
    air_temp: Thermometer,
    water_temp: Waves,
    humidity: CloudRain,
};

export default function Overview({ farm, metrics, alert, zones }: OverviewProps) {
    const [zoneName, setZoneName] = useState(zones[0].name);
    const [batchCode, setBatchCode] = useState<string | null>(null);
    const [range, setRange] = useState<'day' | 'week'>('day');

    const zone = zones.find(({ name }) => name === zoneName) ?? zones[0];
    const batch = zone.batches.find(({ code }) => code === batchCode) ?? zone.batches[zone.batches.length - 1];
    const series = zone[range];
    const latest = useDrift(metrics, zone.latest);
    const active = zones.flatMap(({ batches }) => batches).sort((a, b) => a.code.localeCompare(b.code));

    // The page renders after the browser has already looked for the anchor.
    useEffect(() => {
        if (window.location.hash === '#alerts') {
            document.getElementById('alerts')?.scrollIntoView({ block: 'center' });
        }
    }, []);

    function selectZone(name: string) {
        setZoneName(name);
        setBatchCode(null);
    }

    function showAlertBatch() {
        if (!alert) {
            return;
        }

        setZoneName(alert.zone);
        setBatchCode(alert.batch);
        document.getElementById('sensors')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    return (
        <DemoShell title={farm} user="Operator">
            <div className="flex flex-col gap-5">
                <header className="flex flex-wrap items-end gap-x-6 gap-y-3">
                    <div>
                        <h1 className="text-[28px] leading-tight font-bold">{farm}</h1>
                        <p className="text-bone/75 mt-1 flex items-center gap-2 text-sm">
                            <span aria-hidden className="bg-tech animate-blip size-2 rounded-full" />
                            Live streaming
                        </p>
                    </div>
                    <div role="group" aria-label="Zone" className="flex gap-1 sm:ml-auto">
                        {zones.map(({ name }) => (
                            <button
                                key={name}
                                type="button"
                                aria-pressed={name === zone.name}
                                onClick={() => selectZone(name)}
                                className={cn(
                                    'min-h-11 border-b-2 px-3 text-[15px] font-semibold',
                                    name === zone.name ? 'border-tech text-tech' : 'text-bone/75 hover:text-bone border-transparent',
                                )}
                            >
                                {name}
                            </button>
                        ))}
                    </div>
                </header>

                <div id="alerts" className="scroll-mt-20">
                    <AlertBanner alert={alert} onShow={showAlertBatch} />
                </div>

                {zone.batches.length > 0 && (
                    <div role="group" aria-label={`Batches in ${zone.name}`} className="flex flex-wrap gap-2">
                        {zone.batches.map(({ code, variety, day }) => (
                            <button
                                key={code}
                                type="button"
                                aria-pressed={code === batch?.code}
                                onClick={() => setBatchCode(code)}
                                className={cn(
                                    'flex min-h-11 items-center gap-2 rounded-xl border px-3.5 text-sm tabular-nums',
                                    code === batch?.code ? 'border-tech/60 bg-tech/12 text-tech' : 'border-bone/20 text-bone/85 hover:border-bone/50',
                                )}
                            >
                                {code === alert?.batch && <TriangleAlert className="text-amber size-4" aria-label="Has an alert" />}
                                {code} · {variety} · day {day}
                            </button>
                        ))}
                    </div>
                )}

                <section
                    id="sensors"
                    aria-label={`Sensors in ${zone.name}`}
                    className="grid scroll-mt-20 grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6"
                >
                    {metrics.map((metric) => (
                        <SensorCard key={metric.key} metric={metric} value={latest?.[metric.key]} />
                    ))}
                    <div className="border-bone/25 flex flex-col rounded-2xl border border-dashed p-4">
                        <span className="text-bone/80 flex items-center gap-2 text-sm">
                            <Camera className="size-4" aria-hidden />
                            Camera
                        </span>
                        <span className="text-bone/80 mt-auto pt-3 text-[15px]">Coming with pilot</span>
                    </div>
                </section>

                <div className="flex items-center justify-between gap-3">
                    <h2 className="text-lg font-semibold">Readings in {zone.name}</h2>
                    <div role="group" aria-label="Time range" className="border-bone/20 flex rounded-full border p-0.5">
                        {(['day', 'week'] as const).map((option) => (
                            <button
                                key={option}
                                type="button"
                                aria-pressed={range === option}
                                onClick={() => setRange(option)}
                                className={cn(
                                    'min-h-11 min-w-14 rounded-full px-4 text-sm font-semibold',
                                    range === option ? 'bg-tech text-forest' : 'text-bone/80',
                                )}
                            >
                                {option === 'day' ? '24H' : '7D'}
                            </button>
                        ))}
                    </div>
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Panel>
                        <PanelTitle className="mb-4">Nutrients</PanelTitle>
                        <MetricCharts metrics={metrics} keys={['ec', 'ph']} series={series} endLabel="Now" />
                    </Panel>
                    <Panel>
                        <PanelTitle className="mb-4">Climate</PanelTitle>
                        <MetricCharts metrics={metrics} keys={['air_temp', 'water_temp', 'humidity']} series={series} endLabel="Now" />
                    </Panel>
                </div>
                <ReadingsTable metrics={metrics} series={series} />

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <SensorHealth metrics={metrics} zone={zone} />

                    <Panel>
                        <PanelTitle>Growth cycle</PanelTitle>
                        {batch ? (
                            <>
                                <p className="text-bone/75 mt-0.5 text-sm">
                                    {batch.code} · {batch.variety} · {batch.statusLabel}
                                </p>
                                <p className="mt-4 mb-2 flex items-baseline gap-2 tabular-nums">
                                    <span className="text-tech text-[32px] leading-none font-bold">Day {batch.day}</span>
                                    <span className="text-bone/75">of {batch.cycleDays}</span>
                                    <span className="text-bone/75 ml-auto text-sm">{batch.progress}%</span>
                                </p>
                                <ProgressBar percent={batch.progress} label={`${batch.code} growth`} />
                                <dl className="mt-5 grid grid-cols-2 gap-4">
                                    <Fact label="Planted" note={batch.sownRelative}>
                                        {batch.sown}
                                    </Fact>
                                    <Fact label="Expected harvest" note={batch.harvestRelative}>
                                        {batch.harvest}
                                    </Fact>
                                    <Fact label="Grown for">{batch.allocations.map(({ client }) => client).join(', ') || 'Buffer stock'}</Fact>
                                    <Fact label="Plants">{batch.plants}</Fact>
                                </dl>
                                <Link href={`/farm/batches/${batch.code}`} className={cn(secondaryButton, 'mt-5')}>
                                    Open batch
                                </Link>
                            </>
                        ) : (
                            <p className="text-bone/75 mt-3">Nothing is growing in {zone.name}.</p>
                        )}
                    </Panel>

                    <Panel className="md:col-span-2 xl:col-span-1">
                        <PanelTitle className="mb-4">Recent events in {zone.name}</PanelTitle>
                        {zone.events.length > 0 ? (
                            <ul className="flex flex-col gap-3.5">
                                {zone.events.map((event) => (
                                    <li key={event.id} className="text-[15px] leading-snug">
                                        <span className={event.type === 'alert' ? 'text-amber' : undefined}>{event.description}</span>
                                        <span className="text-bone/70 block text-[13px] tabular-nums">
                                            {event.at} · {event.batch}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="text-bone/75">No events yet.</p>
                        )}
                    </Panel>
                </div>

                <Panel>
                    <div className="mb-3 flex items-center justify-between gap-3">
                        <PanelTitle>Active batches</PanelTitle>
                        <Link href="/farm/batches" className="text-bone/85 flex min-h-11 items-center text-sm underline underline-offset-4">
                            All batches
                        </Link>
                    </div>
                    <BatchList batches={active} alertBatch={alert?.batch} />
                </Panel>
            </div>
        </DemoShell>
    );
}

function AlertBanner({ alert, onShow }: { alert: FarmAlert | null; onShow: () => void }) {
    const [processing, setProcessing] = useState(false);

    if (!alert) {
        return <p className="border-bone/15 text-bone/80 rounded-2xl border px-4 py-3">No open alerts.</p>;
    }

    if (alert.acknowledgedAt) {
        return (
            <div className="border-bone/15 bg-bone/[.045] flex flex-wrap items-center gap-x-3 gap-y-1 rounded-2xl border px-4 py-3 text-[15px]">
                <Check className="text-tech size-5 shrink-0" aria-hidden />
                <span>Acknowledged by Operator</span>
                <span className="text-bone/75 text-sm">
                    {alert.title}. {alert.zone} · {alert.batch}.
                </span>
            </div>
        );
    }

    return (
        <div role="alert" className="border-amber/60 bg-amber/10 flex flex-wrap items-center gap-4 rounded-2xl border p-4">
            <TriangleAlert className="text-amber size-7 shrink-0" aria-hidden />
            <div className="min-w-0 flex-1 basis-60">
                <p className="text-amber font-semibold">{alert.title}</p>
                <p className="mt-0.5 text-[15px]">
                    {alert.zone} · {alert.batch}. <strong className="text-amber font-semibold">{alert.value}</strong> against optimal {alert.optimal}.
                </p>
            </div>
            <div className="flex gap-2">
                <button type="button" onClick={onShow} className={secondaryButton}>
                    Go to batch
                </button>
                <button
                    type="button"
                    disabled={processing}
                    onClick={() =>
                        router.post(
                            `/farm/alerts/${alert.id}/acknowledge`,
                            {},
                            {
                                preserveScroll: true,
                                preserveState: true,
                                onStart: () => setProcessing(true),
                                onFinish: () => setProcessing(false),
                            },
                        )
                    }
                    className={primaryButton}
                >
                    Acknowledge
                </button>
            </div>
        </div>
    );
}

function SensorCard({ metric, value }: { metric: Metric; value?: number }) {
    const Icon = ICONS[metric.key] ?? Droplets;
    const isHigh = value !== undefined && value > metric.max;
    const isOut = isHigh || (value !== undefined && value < metric.min);

    return (
        <div className={cn('rounded-2xl border p-4', isOut ? 'border-amber/60 bg-amber/10' : 'border-bone/12 bg-bone/[.045]')}>
            <span className="text-bone/80 flex items-center gap-2 text-sm">
                <Icon className="size-4" aria-hidden />
                {metric.label}
            </span>
            <p className="mt-2.5 whitespace-nowrap tabular-nums">
                <span className={cn('text-[28px] leading-none font-bold', isOut ? 'text-amber' : 'text-tech')}>
                    {value === undefined ? '—' : value.toFixed(metric.decimals)}
                </span>{' '}
                <span className="text-bone/75 text-sm">{metric.unit}</span>
            </p>
            <p className="text-bone/75 mt-2 text-[13px] tabular-nums">Optimal {band(metric.min, metric.max)}</p>
            <p className={cn('mt-1 flex items-center gap-1.5 text-[13px] font-medium', isOut && 'text-amber')}>
                {isOut && <TriangleAlert className="size-3.5" aria-hidden />}
                {value === undefined ? 'No reading' : isOut ? (isHigh ? 'High' : 'Low') : 'In range'}
            </p>
        </div>
    );
}

function SensorHealth({ metrics, zone }: { metrics: Metric[]; zone: ZoneOverview }) {
    const inRange = zone.latest ? metrics.filter(({ key, min, max }) => zone.latest && zone.latest[key] >= min && zone.latest[key] <= max).length : 0;
    const outside = metrics.length - inRange;
    const percent = Math.round((inRange / metrics.length) * 100);

    return (
        <Panel>
            <PanelTitle>Sensor health</PanelTitle>
            <p className="text-bone/75 mt-0.5 text-sm">{zone.name}, latest reading</p>
            <div className="mt-5 flex items-center gap-6">
                <div
                    aria-hidden
                    className="grid size-32 shrink-0 place-items-center rounded-full"
                    style={{ background: `conic-gradient(var(--color-tech) 0 ${percent}%, var(--color-amber) 0)` }}
                >
                    <span className="bg-forest text-tech grid size-[100px] place-items-center rounded-full text-[28px] font-bold tabular-nums">
                        {percent}%
                    </span>
                </div>
                <ul className="flex flex-col gap-2.5 text-[15px]">
                    <li className="flex items-center gap-2.5">
                        <span aria-hidden className="bg-tech size-3 rounded-[3px]" />
                        {inRange} in range
                    </li>
                    <li className="flex items-center gap-2.5">
                        <span aria-hidden className="bg-amber size-3 rounded-[3px]" />
                        {outside} out of range
                    </li>
                </ul>
            </div>
        </Panel>
    );
}
