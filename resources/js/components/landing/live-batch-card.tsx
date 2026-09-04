import { type LiveBatch } from '@/types/landing';

interface LiveBatchCardProps {
    batch: LiveBatch;
    className?: string;
}

/**
 * The sensor readout shown in the hero.
 *
 * The source prototype duplicated this markup twice -- once for desktop, once
 * for mobile -- and swapped between them with a matchMedia listener in React
 * state. That is one component and two breakpoint utilities' worth of work, so
 * this renders once and the hero positions it with CSS. It also avoids the
 * hydration mismatch the state-driven version would cause under SSR, where the
 * server has no viewport to measure.
 *
 * The figures are illustrative, not live telemetry.
 */
export default function LiveBatchCard({ batch, className = '' }: LiveBatchCardProps) {
    return (
        <div className={`border-bone/15 bg-forest text-bone rounded-2xl border p-4 shadow-[0_18px_40px_-22px_rgba(0,0,0,.6)] ${className}`}>
            <div className="mb-3 flex items-center justify-between gap-3">
                <div className="text-bone/80 flex items-center gap-2 text-[10px] font-medium tracking-[.18em]">
                    <span className="bg-tech animate-blip size-2 shrink-0 rounded-full" />
                    LIVE · {batch.site}
                </div>
                <div className="text-bone/60 text-[9.5px] tracking-[.1em]">{batch.status}</div>
            </div>

            <div className="mb-3.5 flex items-center gap-3.5">
                <div
                    className="size-15 shrink-0 rounded-full shadow-[inset_0_0_0_1px_rgba(247,245,240,.12)]"
                    style={{
                        background: `conic-gradient(var(--color-tech) 0 ${batch.progressPercent}%, rgba(247,245,240,.15) 0)`,
                    }}
                />
                <div className="min-w-0 flex-1">
                    <div className="mb-1 truncate text-sm font-semibold">{batch.batch}</div>
                    <div className="text-bone/70 text-[11px]">
                        {batch.progressLabel} · <span className="text-tech">{batch.progressNote}</span>
                    </div>
                </div>
            </div>

            <dl className="border-bone/10 grid grid-cols-3 gap-x-2.5 gap-y-3 border-t pt-3.5 tabular-nums">
                {batch.readings.map((reading) => (
                    <div key={reading.label}>
                        <dt className="text-bone/70 text-[9.5px] tracking-[.12em]">{reading.label}</dt>
                        <dd className={`text-[15px] ${reading.highlight ? 'text-tech' : ''}`}>
                            {reading.value}
                            {reading.unit ? <span className="text-bone/70 text-[9.5px]">{reading.unit}</span> : null}
                        </dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}
