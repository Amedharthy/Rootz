import { RootzMark, RootzWordmark } from '@/components/landing/brand-mark';
import { Head } from '@inertiajs/react';

interface PublicBatchProps {
    batch: {
        code: string;
        variety: string;
        farm: string;
        stage: string;
        day: number;
        cycleDays: number;
        sown: string;
        sownRelative: string;
        harvest: string;
        harvestRelative: string;
        isHarvested: boolean;
        conditions: { label: string; unit: string; average: string; low: string; high: string }[];
    };
}

/** Where a printed QR code lands. Built for a stranger's phone on mobile data. */
export default function PublicBatch({ batch }: PublicBatchProps) {
    const progress = Math.round((batch.day / batch.cycleDays) * 100);

    return (
        <div className="bg-bone text-ink min-h-svh font-sans">
            <Head title={`${batch.code} ${batch.variety}`}>
                <meta name="robots" content="noindex, nofollow" />
                <meta name="theme-color" content="#1c2521" />
                <style>{'html,body{background-color:#f7f5f0}'}</style>
            </Head>

            <header className="bg-forest text-bone px-5 pt-5 pb-9">
                <div className="mx-auto max-w-[560px]">
                    <a href="/" className="flex min-h-11 w-fit items-center gap-2.5" aria-label="ROOTZ home">
                        <RootzMark className="text-tech h-7 w-auto" />
                        <RootzWordmark className="h-4 w-auto" />
                    </a>
                    <p className="text-bone/80 mt-8 tabular-nums">{batch.code}</p>
                    <h1 className="mt-1 text-[40px] leading-none font-extrabold">{batch.variety}</h1>
                    <p className="mt-3 text-lg">Grown at {batch.farm}</p>

                    <p className="mt-8 mb-2 flex items-baseline justify-between">
                        <span className="text-tech text-xl font-bold tabular-nums">
                            {batch.isHarvested ? batch.stage : `Day ${batch.day} of ${batch.cycleDays}`}
                        </span>
                        {!batch.isHarvested && <span className="text-bone/85">{batch.stage}</span>}
                    </p>
                    <div
                        role="progressbar"
                        aria-label="Growth"
                        aria-valuenow={progress}
                        aria-valuemin={0}
                        aria-valuemax={100}
                        className="bg-bone/15 h-2.5 overflow-hidden rounded-full"
                    >
                        <div className="bg-tech h-full rounded-full" style={{ width: `${progress}%` }} />
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-[560px] px-5 py-7">
                <dl className="grid grid-cols-2 gap-4">
                    {[
                        ['Sown', batch.sown, batch.sownRelative],
                        [batch.isHarvested ? 'Harvested' : 'Expected harvest', batch.harvest, batch.harvestRelative],
                    ].map(([label, date, relative]) => (
                        <div key={label}>
                            <dt className="text-stone">{label}</dt>
                            <dd className="text-lg leading-snug font-semibold">
                                {date}
                                <span className="text-stone block text-base font-normal">{relative}</span>
                            </dd>
                        </div>
                    ))}
                </dl>

                <h2 className="mt-9 text-xl font-bold">Growing conditions</h2>
                {batch.conditions.length > 0 ? (
                    <>
                        <p className="text-stone">Average since sowing, with the lowest and highest reading.</p>
                        <table className="mt-3 w-full tabular-nums">
                            <thead className="sr-only">
                                <tr>
                                    <th>Reading</th>
                                    <th>Average</th>
                                    <th>Range</th>
                                </tr>
                            </thead>
                            <tbody>
                                {batch.conditions.map((condition) => (
                                    <tr key={condition.label} className="border-line border-t">
                                        <th className="py-3.5 text-left font-normal">{condition.label}</th>
                                        <td className="py-3.5 text-right text-lg font-bold whitespace-nowrap">
                                            {condition.average} <span className="text-stone text-sm font-normal">{condition.unit}</span>
                                        </td>
                                        <td className="text-stone w-32 py-3.5 text-right text-[15px] whitespace-nowrap">
                                            {condition.low} to {condition.high}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </>
                ) : (
                    <p className="text-stone mt-1">No readings yet. They start within the hour.</p>
                )}

                <footer className="border-line text-stone mt-8 flex justify-between gap-3 border-t pt-5 text-[15px]">
                    <span>Prototype · demo data</span>
                    <a href="/" className="underline underline-offset-4">
                        rootz.om
                    </a>
                </footer>
            </main>
        </div>
    );
}
