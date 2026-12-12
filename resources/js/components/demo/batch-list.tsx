import { StatusBadge } from '@/components/demo/ui';
import { type BatchSummary } from '@/types/demo';
import { Link } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';

function Allocation({ batch }: { batch: BatchSummary }) {
    const shares = batch.allocations.map(({ client, percent }) => `${client} ${percent}%`);

    if (batch.bufferPercent > 0) {
        shares.push(`Buffer ${batch.bufferPercent}%`);
    }

    return <>{shares.join(' · ')}</>;
}

function AlertMark() {
    return (
        <span className="text-amber inline-flex items-center gap-1 text-[13px] font-medium">
            <TriangleAlert className="size-3.5" aria-hidden />
            Alert
        </span>
    );
}

/** A table on wide screens, cards on a phone. */
export default function BatchList({ batches, alertBatch }: { batches: BatchSummary[]; alertBatch?: string }) {
    return (
        <>
            <table className="hidden w-full text-left text-[15px] min-[820px]:table">
                <thead className="text-bone/70 text-[13px]">
                    <tr>
                        {['Batch', 'Variety', 'Zone', 'Day', 'Status', 'Allocation'].map((heading) => (
                            <th key={heading} className="px-3 py-2 font-medium">
                                {heading}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {batches.map((batch) => (
                        <tr key={batch.code} className="border-bone/10 hover:bg-bone/5 border-t">
                            <td className="p-0">
                                <Link
                                    href={`/farm/batches/${batch.code}`}
                                    className="flex min-h-12 items-center px-3 font-semibold whitespace-nowrap tabular-nums underline-offset-4 hover:underline"
                                >
                                    {batch.code}
                                </Link>
                            </td>
                            <td className="px-3 whitespace-nowrap">{batch.variety}</td>
                            <td className="px-3 whitespace-nowrap">{batch.zone}</td>
                            <td className="px-3 whitespace-nowrap tabular-nums">
                                {batch.day} of {batch.cycleDays}
                            </td>
                            <td className="px-3">
                                <span className="flex items-center gap-2">
                                    <StatusBadge status={batch.status} label={batch.statusLabel} />
                                    {batch.code === alertBatch && <AlertMark />}
                                </span>
                            </td>
                            <td className="text-bone/80 px-3 text-sm">
                                <Allocation batch={batch} />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>

            <ul className="flex flex-col gap-3 min-[820px]:hidden">
                {batches.map((batch) => (
                    <li key={batch.code}>
                        <Link href={`/farm/batches/${batch.code}`} className="border-bone/12 active:bg-bone/8 block rounded-xl border p-4">
                            <span className="flex flex-wrap items-center gap-2">
                                <strong className="mr-auto font-semibold tabular-nums">{batch.code}</strong>
                                {batch.code === alertBatch && <AlertMark />}
                                <StatusBadge status={batch.status} label={batch.statusLabel} />
                            </span>
                            <span className="mt-2 block text-[15px]">
                                {batch.variety} · {batch.zone} · day {batch.day} of {batch.cycleDays}
                            </span>
                            <span className="text-bone/75 mt-1 block text-sm">
                                <Allocation batch={batch} />
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </>
    );
}
