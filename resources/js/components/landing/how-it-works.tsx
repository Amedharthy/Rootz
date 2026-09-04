import { type LandingContent, type StepIcon } from '@/types/landing';

/*
 * The source design drew these in two colours -- a green and a blue. The blue
 * is not part of the ROOTZ identity, so every stroke here is Forest Green and
 * weight alone carries the emphasis.
 */
const STEP_ICONS: Record<StepIcon, React.ReactNode> = {
    sense: (
        <>
            <circle cx="18" cy="18" r="6" strokeWidth="1.6" />
            <path d="M18 4v5M18 27v5M4 18h5M27 18h5" strokeWidth="1.6" strokeLinecap="round" />
        </>
    ),
    analyze: (
        <>
            <path d="M8 28V17M18 28V8M28 28v-7" strokeWidth="1.6" strokeLinecap="round" />
            <circle cx="18" cy="8" r="2.4" strokeWidth="1.4" />
        </>
    ),
    grow: (
        <>
            <path d="M18 30V12" strokeWidth="1.6" strokeLinecap="round" />
            <path d="M18 18c0-5 3.5-8 8-8 0 5-3.5 8-8 8zM18 22c0-4-3-6.5-7-6.5 0 4 3 6.5 7 6.5z" strokeWidth="1.5" strokeLinejoin="round" />
        </>
    ),
    trace: (
        <>
            <rect x="7" y="7" width="22" height="22" rx="3" strokeWidth="1.6" />
            <rect x="12" y="12" width="5" height="5" fill="currentColor" stroke="none" />
            <rect x="20" y="12" width="4" height="4" strokeWidth="1.4" />
            <rect x="12" y="20" width="4" height="4" strokeWidth="1.4" />
            <rect x="20" y="20" width="5" height="5" fill="currentColor" stroke="none" />
        </>
    ),
};

export default function HowItWorks({ howItWorks }: { howItWorks: LandingContent['howItWorks'] }) {
    return (
        <section id="how" className="relative z-5 mx-auto mt-16 max-w-[1220px] px-6">
            <div className="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-[repeat(auto-fit,minmax(210px,1fr))]">
                <div className="bg-forest text-bone flex flex-col justify-between gap-5 rounded-[18px] p-6 shadow-[0_24px_48px_-28px_rgba(28,37,33,.5)]">
                    <p className="text-tech text-[11px] font-medium tracking-[.2em]">{howItWorks.eyebrow}</p>
                    <h2 className="text-[21px] leading-[1.3] font-semibold text-balance">{howItWorks.heading}</h2>
                </div>

                {howItWorks.steps.map((step) => (
                    <article
                        key={step.number}
                        className="border-line rounded-[18px] border bg-white p-6 shadow-[0_20px_44px_-30px_rgba(43,43,40,.3)]"
                    >
                        <svg viewBox="0 0 36 36" aria-hidden className="stroke-forest text-forest mb-3.5 size-9 fill-none">
                            {STEP_ICONS[step.icon]}
                        </svg>
                        <p className="text-stone-dim mb-1.5 text-[11px] font-medium tabular-nums">{step.number}</p>
                        <h3 className="mb-2 text-[16.5px] font-semibold">{step.title}</h3>
                        <p className="text-stone text-sm leading-[1.55]">{step.body}</p>
                    </article>
                ))}
            </div>
        </section>
    );
}
