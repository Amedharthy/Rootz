import DemoShell from '@/components/demo/demo-shell';
import { MetricCharts, ReadingsTable } from '@/components/demo/metric-chart';
import { describedBy, Fact, Field, field, FieldError, Panel, PanelTitle, primaryButton, ProgressBar, secondaryButton } from '@/components/demo/ui';
import { cn } from '@/lib/utils';
import { type BatchDetail, type Metric, type ZoneOption } from '@/types/demo';
import { Link, useForm } from '@inertiajs/react';
import { Check, Download, Lock, Pencil } from 'lucide-react';
import { type FormEvent } from 'react';

interface ShowBatchProps {
    batch: BatchDetail;
    metrics: Metric[];
    channels: ZoneOption[];
}

export default function ShowBatch({ batch, metrics, channels }: ShowBatchProps) {
    const milestones = batch.events.filter(({ type }) => ['status', 'harvest', 'alert'].includes(type)).reverse();

    return (
        <DemoShell title={batch.code} user="Operator">
            <header className="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <Link href="/farm/batches" className="text-bone/80 flex min-h-11 w-fit items-center underline underline-offset-4">
                        All batches
                    </Link>
                    <h1 className="text-[28px] leading-tight font-bold tabular-nums">{batch.code}</h1>
                    <p className="text-bone/80 mt-1">{[...new Set([batch.variety, batch.zone, batch.statusLabel])].join(' · ')}</p>
                </div>
                {batch.isEditable && (
                    <Link href={`/farm/batches/${batch.code}/edit`} className={secondaryButton}>
                        <Pencil className="size-4" aria-hidden />
                        Edit
                    </Link>
                )}
            </header>

            <Stages batch={batch} />

            <div className="mt-4 grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div className="flex min-w-0 flex-col gap-4">
                    <Panel>
                        <p className="mb-2 flex items-baseline gap-2 tabular-nums">
                            <span className="text-tech text-[32px] leading-none font-bold">Day {batch.day}</span>
                            <span className="text-bone/75">of {batch.cycleDays}</span>
                            <span className="text-bone/75 ml-auto text-sm">{batch.progress}%</span>
                        </p>
                        <ProgressBar percent={batch.progress} label="Growth" />
                        <dl className="mt-5 grid grid-cols-2 gap-x-4 gap-y-5 sm:grid-cols-3">
                            <Fact label="Sown" note={batch.sownRelative}>
                                {batch.sown}
                            </Fact>
                            <Fact label={batch.isHarvested ? 'Harvested' : 'Expected harvest'} note={batch.harvestRelative}>
                                {batch.harvest}
                            </Fact>
                            <Fact label="Plants">{batch.plants}</Fact>
                            <Fact label="Seed" note={`Lot ${batch.seedLot}`}>
                                {batch.seedVariety}
                            </Fact>
                            <Fact label="Client allocation">
                                {batch.allocations.map(({ client, percent }) => (
                                    <span key={client} className="block">
                                        {client} {percent}%
                                    </span>
                                ))}
                                <span className="text-bone/75 block">Buffer {batch.bufferPercent}%</span>
                            </Fact>
                            <Fact label="Location">
                                {batch.placements.map(({ zone, from }) => (
                                    <span key={zone + from} className="block">
                                        {zone} <span className="text-bone/75 text-[13px]">from {from}</span>
                                    </span>
                                ))}
                            </Fact>
                        </dl>
                        {batch.notes && (
                            <div className="border-bone/12 mt-5 border-t pt-4">
                                <h2 className="text-bone/70 text-[13px]">Notes</h2>
                                <p className="mt-0.5 break-words whitespace-pre-wrap">{batch.notes}</p>
                            </div>
                        )}
                    </Panel>

                    {batch.harvestRecord && <HarvestRecord record={batch.harvestRecord} />}

                    <Panel>
                        <PanelTitle className="mb-4">Readings</PanelTitle>
                        {batch.series.labels.length > 1 ? (
                            <>
                                <MetricCharts metrics={metrics} keys={metrics.map(({ key }) => key)} series={batch.series} />
                                <ReadingsTable metrics={metrics} series={batch.series} />
                            </>
                        ) : (
                            <p className="text-bone/80">No readings yet. Sensors report every hour.</p>
                        )}
                    </Panel>

                    <Panel>
                        <PanelTitle className="mb-4">Action log</PanelTitle>
                        <ul>
                            {batch.events.map((event) => (
                                <li key={event.id} className="border-bone/10 border-t py-2.5 first:border-t-0 sm:flex sm:gap-4">
                                    <span className="text-bone/75 shrink-0 text-sm tabular-nums sm:w-28 sm:pt-0.5">{event.at}</span>
                                    <span className="block flex-1">{event.description}</span>
                                    <span className="text-bone/75 text-sm sm:pt-0.5">{event.actor}</span>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                </div>

                <div className="flex min-w-0 flex-col gap-4 max-lg:order-first">
                    <NextStep batch={batch} channels={channels} />

                    <Panel>
                        <PanelTitle>QR code</PanelTitle>
                        <p className="text-bone/80 mt-0.5 text-sm">
                            Opens{' '}
                            <a href={`/batch/${batch.code}`} className="text-bone break-all underline underline-offset-4">
                                {batch.publicUrl.replace(/^https?:\/\//, '')}
                            </a>
                        </p>
                        <img
                            src={`/farm/batches/${batch.code}/qr.svg`}
                            alt={`QR code for ${batch.code}`}
                            width={220}
                            height={220}
                            className="mx-auto my-4 rounded-xl bg-white"
                        />
                        <a href={`/farm/batches/${batch.code}/qr.svg?download=1`} download className={cn(secondaryButton, 'w-full')}>
                            <Download className="size-4" aria-hidden />
                            Download SVG
                        </a>
                    </Panel>

                    <Panel>
                        <PanelTitle className="mb-4">Timeline</PanelTitle>
                        <ol className="border-bone/20 ml-1.5 flex flex-col gap-4 border-l pl-5">
                            {milestones.map((event) => (
                                <li key={event.id} className="relative leading-snug">
                                    <span
                                        aria-hidden
                                        className={cn(
                                            'absolute top-1.5 -left-[25px] size-2.5 rounded-full',
                                            event.type === 'alert' ? 'bg-amber' : 'bg-tech',
                                        )}
                                    />
                                    {event.description}
                                    <span className="text-bone/75 block text-[13px] tabular-nums">{event.at}</span>
                                </li>
                            ))}
                        </ol>
                    </Panel>
                </div>
            </div>
        </DemoShell>
    );
}

function Stages({ batch }: { batch: BatchDetail }) {
    const current = batch.stages.findIndex(({ value }) => value === batch.status);

    return (
        <ol aria-label="Stages" className="-mx-4 flex gap-1.5 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
            {batch.stages.map(({ value, label }, index) => (
                <li
                    key={value}
                    aria-current={index === current ? 'step' : undefined}
                    className={cn(
                        'flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-lg px-3 text-sm whitespace-nowrap',
                        index === current && 'bg-tech text-forest font-semibold',
                        index < current && 'bg-tech/15 text-bone',
                        index > current && 'bg-bone/6 text-bone/75',
                    )}
                >
                    {index < current && <Check className="text-tech size-3.5" aria-label="Done" />}
                    {label}
                </li>
            ))}
        </ol>
    );
}

function NextStep({ batch, channels }: { batch: BatchDetail; channels: ZoneOption[] }) {
    const next = batch.nextStatus;
    const roomiest = [...channels].sort((a, b) => b.free - a.free)[0];
    const form = useForm({
        zone_id: roomiest?.id ?? 0,
        total_weight_kg: '',
        grade: 'A',
        reject_count: '0',
        reject_reason: '',
    });
    const errors = form.errors as Record<string, string>;

    if (batch.isLocked) {
        return (
            <Panel className="flex gap-3">
                <Lock className="text-bone/80 mt-0.5 size-5 shrink-0" aria-hidden />
                <p>This batch is read-only, because its QR code is printed for the event.</p>
            </Panel>
        );
    }

    if (!next) {
        return null;
    }

    const isTransplant = next.value === 'transplanted';
    const isHarvest = next.value === 'harvested';

    const goodHeads = batch.plants - (Number(form.data.reject_count) || 0);
    const averageWeight = goodHeads > 0 ? Math.round(((Number(form.data.total_weight_kg) || 0) * 1000) / goodHeads) : 0;

    function submit(event: FormEvent) {
        event.preventDefault();

        if (!next) {
            return;
        }

        form.transform(({ zone_id, ...harvest }) => ({
            to: next.value,
            ...(isTransplant ? { zone_id } : {}),
            ...(isHarvest ? harvest : {}),
        }));
        form.post(`/farm/batches/${batch.code}/advance`, { preserveScroll: true, onSuccess: () => form.reset() });
    }

    return (
        <Panel>
            <PanelTitle>Next stage: {next.label}</PanelTitle>
            <form onSubmit={submit} noValidate className="mt-4 flex flex-col gap-4">
                {isTransplant && (
                    <Field id="channel" label="Channel" error={errors.zone_id} hint={`This batch needs ${batch.plants} places.`}>
                        <select
                            id="channel"
                            value={form.data.zone_id}
                            onChange={(event) => form.setData('zone_id', Number(event.target.value))}
                            {...describedBy('channel', errors.zone_id)}
                            className={field}
                        >
                            {channels.map((channel) => (
                                <option key={channel.id} value={channel.id}>
                                    {channel.name} ({channel.free} free)
                                </option>
                            ))}
                        </select>
                    </Field>
                )}

                {isHarvest && (
                    <>
                        <Field
                            id="total_weight_kg"
                            label="Total weight (kg)"
                            error={errors.total_weight_kg}
                            hint={averageWeight > 0 ? `Average head weight: ${averageWeight} g` : 'The average head weight is worked out from this.'}
                        >
                            <input
                                id="total_weight_kg"
                                type="number"
                                inputMode="decimal"
                                min={0}
                                step="0.01"
                                value={form.data.total_weight_kg}
                                onChange={(event) => form.setData('total_weight_kg', event.target.value)}
                                {...describedBy('total_weight_kg', errors.total_weight_kg)}
                                className={field}
                            />
                        </Field>
                        <div className="grid grid-cols-2 gap-3">
                            <Field id="grade" label="Grade" error={errors.grade}>
                                <select
                                    id="grade"
                                    value={form.data.grade}
                                    onChange={(event) => form.setData('grade', event.target.value)}
                                    {...describedBy('grade', errors.grade)}
                                    className={field}
                                >
                                    {['A', 'B', 'C'].map((grade) => (
                                        <option key={grade}>{grade}</option>
                                    ))}
                                </select>
                            </Field>
                            <Field id="reject_count" label="Rejects" error={errors.reject_count}>
                                <input
                                    id="reject_count"
                                    type="number"
                                    inputMode="numeric"
                                    min={0}
                                    max={batch.plants}
                                    value={form.data.reject_count}
                                    onChange={(event) => form.setData('reject_count', event.target.value)}
                                    {...describedBy('reject_count', errors.reject_count)}
                                    className={field}
                                />
                            </Field>
                        </div>
                        <Field id="reject_reason" label="Reason for rejects (optional)" error={errors.reject_reason}>
                            <input
                                id="reject_reason"
                                value={form.data.reject_reason}
                                maxLength={200}
                                onChange={(event) => form.setData('reject_reason', event.target.value)}
                                {...describedBy('reject_reason', errors.reject_reason)}
                                className={field}
                            />
                        </Field>
                    </>
                )}

                <button type="submit" disabled={form.processing} className={primaryButton}>
                    {form.processing ? 'Saving…' : isHarvest ? 'Record harvest' : `Move to ${next.label}`}
                </button>
                <FieldError message={errors.status ?? errors.to ?? errors.expired} />
            </form>
        </Panel>
    );
}

function HarvestRecord({ record }: { record: NonNullable<BatchDetail['harvestRecord']> }) {
    return (
        <Panel>
            <PanelTitle className="mb-4">Harvest record</PanelTitle>
            <dl className="grid grid-cols-2 gap-x-4 gap-y-5 sm:grid-cols-3">
                <Fact label="Average head weight">{record.averageHeadWeightG} g</Fact>
                <Fact label="Total weight">{record.totalWeightKg} kg</Fact>
                <Fact label="Grade">{record.grade}</Fact>
                <Fact label="Rejects" note={record.rejectReason}>
                    {record.rejectCount}
                </Fact>
                <Fact label="Recorded">{record.harvestedAt}</Fact>
            </dl>
        </Panel>
    );
}
