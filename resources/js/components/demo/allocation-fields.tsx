import { field, FieldError } from '@/components/demo/ui';
import { cn } from '@/lib/utils';
import { type Allocation, type Option } from '@/types/demo';

interface AllocationFieldsProps {
    clients: Option[];
    value: Allocation[];
    onChange: (value: Allocation[]) => void;
    error?: string;
}

/** The client split. Whatever is left over is buffer, so it is shown, never typed. */
export default function AllocationFields({ clients, value, onChange, error }: AllocationFieldsProps) {
    const promised = value.reduce((sum, { percent }) => sum + (Number(percent) || 0), 0);
    const buffer = 100 - promised;

    return (
        <fieldset className="min-w-0">
            <legend className="mb-1.5 text-[15px] font-medium">Client allocation</legend>
            <div className="border-bone/20 divide-bone/12 divide-y rounded-xl border">
                {value.map((allocation, index) => {
                    const client = clients.find(({ id }) => id === allocation.client_id);
                    const id = `allocation-${allocation.client_id}`;

                    return (
                        <div key={allocation.client_id} className="flex items-center gap-3 px-3.5 py-2">
                            <label htmlFor={id} className="min-w-0 flex-1">
                                {client?.name}
                            </label>
                            <input
                                id={id}
                                type="number"
                                inputMode="numeric"
                                min={0}
                                max={100}
                                value={allocation.percent}
                                onChange={(event) =>
                                    onChange(value.map((row, position) => (position === index ? { ...row, percent: event.target.value } : row)))
                                }
                                className={cn(field, 'w-24 text-right tabular-nums')}
                            />
                            <span aria-hidden className="text-bone/75">
                                %
                            </span>
                        </div>
                    );
                })}
                <p className="flex justify-between px-3.5 py-3" aria-live="polite">
                    <span>Buffer</span>
                    <strong className={`font-semibold tabular-nums ${buffer < 0 ? 'text-amber' : ''}`}>{buffer}%</strong>
                </p>
            </div>
            <FieldError message={error ?? (buffer < 0 ? `Client shares add up to ${promised}%. They cannot go over 100%.` : undefined)} />
        </fieldset>
    );
}

/** Nested fields report errors as "allocations.0.percent"; show the first one. */
export function allocationError(errors: Record<string, string>): string | undefined {
    const key = Object.keys(errors).find((name) => name.startsWith('allocations'));

    return key && errors[key];
}

/** An emptied box means zero. */
export function cleanAllocations(value: Allocation[]): Allocation[] {
    return value.map(({ client_id, percent }) => ({ client_id, percent: percent === '' ? 0 : Number(percent) }));
}
