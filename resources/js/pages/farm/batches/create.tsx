import AllocationFields, { allocationError, cleanAllocations } from '@/components/demo/allocation-fields';
import DemoShell from '@/components/demo/demo-shell';
import { expectedHarvest } from '@/components/demo/expected-harvest';
import { describedBy, Field, field, FieldError, Panel, primaryButton, secondaryButton } from '@/components/demo/ui';
import { type Allocation, type Option, type ZoneOption } from '@/types/demo';
import { Link, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';

interface CreateBatchProps {
    varieties: Option[];
    seedVarieties: Option[];
    zones: ZoneOption[];
    clients: Option[];
    cycleDays: number;
    now: string;
    defaultAllocations: Allocation[];
}

export default function CreateBatch({ varieties, seedVarieties, zones, clients, cycleDays, now, defaultAllocations }: CreateBatchProps) {
    const form = useForm({
        variety_id: varieties[0].id,
        seed_variety_id: seedVarieties[0].id,
        seed_lot: '',
        sown_at: now,
        // Seeds start in the nursery, so it is the zone most people want.
        zone_id: (zones.find(({ isChannel }) => !isChannel) ?? zones[0]).id,
        plant_count: '',
        allocations: defaultAllocations,
        notes: '',
    });

    const errors = form.errors as Record<string, string>;
    const zone = zones.find(({ id }) => id === form.data.zone_id) ?? zones[0];
    const harvest = expectedHarvest(form.data.sown_at, cycleDays);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.transform((data) => ({ ...data, allocations: cleanAllocations(data.allocations) }));
        form.post('/farm/batches');
    }

    const select = (name: 'variety_id' | 'seed_variety_id', label: string, options: Option[]) => (
        <Field id={name} label={label} error={errors[name]}>
            <select
                id={name}
                value={form.data[name]}
                onChange={(event) => form.setData(name, Number(event.target.value))}
                {...describedBy(name, errors[name])}
                className={field}
            >
                {options.map((option) => (
                    <option key={option.id} value={option.id}>
                        {option.name}
                    </option>
                ))}
            </select>
        </Field>
    );

    return (
        <DemoShell title="Create batch" user="Operator">
            <h1 className="mb-5 text-[28px] leading-tight font-bold">Create batch</h1>
            <form onSubmit={submit} noValidate className="max-w-[820px]">
                <Panel className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <p className="mb-1.5 text-[15px] font-medium">Batch ID</p>
                        <p className="border-bone/20 text-bone/80 flex min-h-11 items-center rounded-xl border border-dashed px-3.5">
                            Assigned automatically
                        </p>
                    </div>
                    {select('variety_id', 'Variety', varieties)}
                    {select('seed_variety_id', 'Seed variety', seedVarieties)}
                    <Field id="seed_lot" label="Seed lot number" error={errors.seed_lot}>
                        <input
                            id="seed_lot"
                            value={form.data.seed_lot}
                            maxLength={60}
                            autoComplete="off"
                            onChange={(event) => form.setData('seed_lot', event.target.value)}
                            {...describedBy('seed_lot', errors.seed_lot)}
                            className={field}
                        />
                    </Field>
                    <Field
                        id="sown_at"
                        label="Sowing date and time"
                        error={errors.sown_at}
                        hint={harvest ? `Expected harvest: ${harvest}` : 'Enter a date to see the expected harvest.'}
                    >
                        <input
                            id="sown_at"
                            type="datetime-local"
                            value={form.data.sown_at}
                            onChange={(event) => form.setData('sown_at', event.target.value)}
                            {...describedBy('sown_at', errors.sown_at)}
                            className={field}
                        />
                    </Field>
                    <Field id="zone_id" label="Zone or channel" error={errors.zone_id}>
                        <select
                            id="zone_id"
                            value={form.data.zone_id}
                            onChange={(event) => form.setData('zone_id', Number(event.target.value))}
                            {...describedBy('zone_id', errors.zone_id)}
                            className={field}
                        >
                            {zones.map((option) => (
                                <option key={option.id} value={option.id}>
                                    {option.name} ({option.free} free)
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field
                        id="plant_count"
                        label="Number of plants"
                        error={errors.plant_count}
                        hint={`${zone.free} of ${zone.capacity} places are free in ${zone.name}.`}
                    >
                        <input
                            id="plant_count"
                            type="number"
                            inputMode="numeric"
                            min={1}
                            max={zone.free}
                            value={form.data.plant_count}
                            onChange={(event) => form.setData('plant_count', event.target.value)}
                            {...describedBy('plant_count', errors.plant_count)}
                            className={field}
                        />
                    </Field>
                    <div className="sm:col-span-2">
                        <AllocationFields
                            clients={clients}
                            value={form.data.allocations}
                            onChange={(allocations) => form.setData('allocations', allocations)}
                            error={allocationError(errors)}
                        />
                    </div>
                    <div className="sm:col-span-2">
                        <Field id="notes" label="Notes (optional)" error={errors.notes}>
                            <textarea
                                id="notes"
                                rows={3}
                                maxLength={1000}
                                value={form.data.notes}
                                onChange={(event) => form.setData('notes', event.target.value)}
                                {...describedBy('notes', errors.notes)}
                                className={field}
                            />
                        </Field>
                    </div>
                </Panel>

                <FieldError message={errors.expired} />
                <div className="mt-5 flex flex-wrap gap-3">
                    <button type="submit" disabled={form.processing} className={primaryButton}>
                        {form.processing ? 'Creating…' : 'Create batch'}
                    </button>
                    <Link href="/farm/batches" className={secondaryButton}>
                        Cancel
                    </Link>
                </div>
            </form>
        </DemoShell>
    );
}
