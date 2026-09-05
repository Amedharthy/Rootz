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
                    Nothing is set over this one, so it runs at full strength --
                    only the Forest frame ties it back to the hero panel.
                */}
                <div className="bg-forest h-[340px] overflow-hidden rounded-[20px]">
                    <img
                        src="/images/about-lettuce-harvest-1200.webp"
                        srcSet="/images/about-lettuce-harvest-800.webp 800w, /images/about-lettuce-harvest-1200.webp 1200w"
                        sizes="(min-width: 768px) 46vw, 100vw"
                        alt={about.imageAlt}
                        width={1200}
                        height={800}
                        loading="lazy"
                        decoding="async"
                        className="size-full object-cover object-[50%_42%]"
                    />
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
