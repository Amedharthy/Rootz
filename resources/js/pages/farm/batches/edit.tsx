import AllocationFields, { allocationError, cleanAllocations } from '@/components/demo/allocation-fields';
import DemoShell from '@/components/demo/demo-shell';
import { expectedHarvest } from '@/components/demo/expected-harvest';
import { describedBy, Field, field, FieldError, Panel, primaryButton, secondaryButton } from '@/components/demo/ui';
import { type Allocation, type Option } from '@/types/demo';
import { Link, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';

interface EditBatchProps {
    batch: {
        code: string;
        variety: string;
        seedVariety: string;
        zone: string;
        freeCapacity: number;
        seed_lot: string;
        plant_count: number;
        sown_at: string;
        canChangeSowingDate: boolean;
        notes: string;
        allocations: Allocation[];
    };
    clients: Option[];
    cycleDays: number;
}

export default function EditBatch({ batch, clients, cycleDays }: EditBatchProps) {
    const form = useForm({
        seed_lot: batch.seed_lot,
        plant_count: String(batch.plant_count),
        sown_at: batch.sown_at,
        notes: batch.notes,
        allocations: batch.allocations,
    });

    const errors = form.errors as Record<string, string>;
    const harvest = expectedHarvest(form.data.sown_at, cycleDays);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.transform(({ sown_at, ...data }) => ({
            ...data,
            ...(batch.canChangeSowingDate ? { sown_at } : {}),
            allocations: cleanAllocations(data.allocations),
        }));
        form.put(`/farm/batches/${batch.code}`);
    }

    return (
        <DemoShell title={`Edit ${batch.code}`} user="Operator">
            <header className="mb-5">
                <h1 className="text-[28px] leading-tight font-bold">Edit {batch.code}</h1>
                <p className="text-bone/80 mt-1">
                    {batch.variety} · {batch.seedVariety} · {batch.zone}
                </p>
            </header>
            <form onSubmit={submit} noValidate className="max-w-[820px]">
                <Panel className="grid gap-5 sm:grid-cols-2">
                    <Field
                        id="plant_count"
                        label="Number of plants"
                        error={errors.plant_count}
                        hint={`${batch.zone} has room for up to ${batch.freeCapacity}.`}
                    >
                        <input
                            id="plant_count"
                            type="number"
                            inputMode="numeric"
                            min={1}
                            max={batch.freeCapacity}
                            value={form.data.plant_count}
                            onChange={(event) => form.setData('plant_count', event.target.value)}
                            {...describedBy('plant_count', errors.plant_count)}
                            className={field}
                        />
                    </Field>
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
                        hint={
                            batch.canChangeSowingDate
                                ? harvest && `Expected harvest: ${harvest}`
                                : 'Fixed, because this batch has already been transplanted.'
                        }
                    >
                        <input
                            id="sown_at"
                            type="datetime-local"
                            value={form.data.sown_at}
                            disabled={!batch.canChangeSowingDate}
                            onChange={(event) => form.setData('sown_at', event.target.value)}
                            {...describedBy('sown_at', errors.sown_at)}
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

                <FieldError message={errors.batch ?? errors.expired} />
                <div className="mt-5 flex flex-wrap gap-3">
                    <button type="submit" disabled={form.processing} className={primaryButton}>
                        {form.processing ? 'Saving…' : 'Save changes'}
                    </button>
                    <Link href={`/farm/batches/${batch.code}`} className={secondaryButton}>
                        Cancel
                    </Link>
                </div>
            </form>
        </DemoShell>
    );
}
