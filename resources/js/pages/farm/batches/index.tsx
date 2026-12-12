import BatchList from '@/components/demo/batch-list';
import DemoShell from '@/components/demo/demo-shell';
import { Panel, primaryButton } from '@/components/demo/ui';
import { cn } from '@/lib/utils';
import { type BatchSummary } from '@/types/demo';
import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

interface BatchIndexProps {
    batches: BatchSummary[];
    filter: string | null;
    total: number;
    statuses: { value: string; label: string; count: number }[];
}

export default function BatchIndex({ batches, filter, total, statuses }: BatchIndexProps) {
    const filters = [{ value: null, label: 'All', count: total }, ...statuses];

    return (
        <DemoShell title="Batches" user="Operator">
            <header className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-[28px] leading-tight font-bold">Batches</h1>
                <Link href="/farm/batches/create" className={primaryButton}>
                    <Plus className="size-4" aria-hidden />
                    Create batch
                </Link>
            </header>

            <nav aria-label="Filter by status" className="-mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
                {filters.map(({ value, label, count }) => (
                    <Link
                        key={label}
                        href={value ? `/farm/batches?status=${value}` : '/farm/batches'}
                        preserveScroll
                        aria-current={value === filter ? 'true' : undefined}
                        className={cn(
                            'flex min-h-11 shrink-0 items-center gap-2 rounded-full border px-4 text-[15px]',
                            value === filter ? 'border-tech bg-tech text-forest font-semibold' : 'border-bone/25 hover:border-bone/60',
                        )}
                    >
                        {label}
                        <span className="tabular-nums opacity-75">{count}</span>
                    </Link>
                ))}
            </nav>

            {batches.length > 0 ? (
                <Panel className="max-[819px]:border-0 max-[819px]:bg-transparent max-[819px]:p-0">
                    <BatchList batches={batches} />
                </Panel>
            ) : (
                <Panel className="text-bone/80">
                    No batches at this stage.{' '}
                    <Link href="/farm/batches" className="text-bone underline underline-offset-4">
                        Show all batches
                    </Link>
                </Panel>
            )}
        </DemoShell>
    );
}
