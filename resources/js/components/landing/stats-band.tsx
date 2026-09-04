import { type Stat } from '@/types/landing';

/**
 * Renders nothing when the list is empty, so the band can be dropped from the
 * page by emptying `landingContent.stats` -- no component edit needed.
 */
export default function StatsBand({ stats }: { stats: Stat[] }) {
    if (stats.length === 0) {
        return null;
    }

    return (
        <section className="bg-forest mt-20 px-6 py-15" aria-label="ROOTZ by the numbers">
            <dl className="mx-auto grid max-w-[1100px] grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-x-6 gap-y-9">
                {stats.map((stat) => (
                    <div key={stat.label}>
                        <dt className="sr-only">{stat.label}</dt>
                        <dd>
                            <span className="text-bone block text-[clamp(2.375rem,4vw,3.375rem)] font-bold tracking-[-.02em] tabular-nums">
                                {stat.value}
                            </span>
                            <span aria-hidden className="text-bone/70 mt-1.5 block text-[11.5px] tracking-[.16em]">
                                {stat.label}
                            </span>
                        </dd>
                    </div>
                ))}
            </dl>
        </section>
    );
}
