import { RootzMark } from '@/components/landing/brand-mark';
import { type LandingContent } from '@/types/landing';

export default function AboutSection({ about }: { about: LandingContent['about'] }) {
    return (
        <section id="about" className="mx-auto max-w-[1220px] px-6 pt-24 pb-10">
            <div className="mx-auto max-w-[840px] text-center">
                <p className="text-stone-dim mb-4.5 text-xs font-medium tracking-[.22em]">{about.eyebrow}</p>
                <h2 className="text-forest text-[clamp(1.5rem,3.2vw,2.375rem)] leading-[1.3] font-semibold text-balance">{about.statement}</h2>
            </div>

            <div className="mt-14 grid items-center gap-7 md:grid-cols-2">
                {/*
                    Placeholder for the sensor photograph, matching the hero's
                    treatment. Replace the whole div with an <img> carrying
                    `about.imageAlt` once the photography exists.
                */}
                <div
                    role="img"
                    aria-label={`Placeholder: ${about.imageAlt}`}
                    className="bg-forest flex h-[340px] items-center justify-center overflow-hidden rounded-[20px]"
                    style={{
                        background:
                            'radial-gradient(110% 80% at 25% 10%, #2b3a32 0%, transparent 60%),' +
                            'radial-gradient(80% 60% at 90% 100%, rgba(196,210,53,.14) 0%, transparent 55%),' +
                            'var(--color-forest)',
                    }}
                >
                    <RootzMark className="text-tech/25 h-24 w-auto" />
                </div>

                <div className="max-w-[480px]">
                    {about.body.map((paragraph, index) => (
                        <p key={paragraph.slice(0, 32)} className={`text-base leading-[1.65] ${index === 0 ? 'text-ink mb-4' : 'text-stone'}`}>
                            {paragraph}
                        </p>
                    ))}
                </div>
            </div>
        </section>
    );
}
