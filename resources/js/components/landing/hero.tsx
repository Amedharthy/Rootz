import { RootzMark, RootzWordmark } from '@/components/landing/brand-mark';
import LiveBatchCard from '@/components/landing/live-batch-card';
import { type LandingContent } from '@/types/landing';
import { Link } from '@inertiajs/react';
import { useId } from 'react';

interface HeroProps {
    hero: LandingContent['hero'];
    batch: LandingContent['liveBatch'];
}

/**
 * Rounds off the corner where the sensor card meets the hero edge, so the card
 * reads as cut out of the panel rather than laid on top of it. Two of these sit
 * outside the card, mirroring the radius back into the bone background.
 */
function InverseCorner({ className }: { className: string }) {
    return (
        <div
            aria-hidden
            className={`absolute size-6.5 ${className}`}
            style={{ background: 'radial-gradient(circle at top left, transparent 26px, var(--color-bone) 26.5px)' }}
        />
    );
}

export default function Hero({ hero, batch }: HeroProps) {
    // The seal's textPath needs an id, and this component could in principle
    // render more than once on a page.
    const sealPathId = useId();

    return (
        <section className="px-3.5 pt-3.5">
            {/* `isolate` keeps the multiply tint below blending against the photo, not the page. */}
            <div className="bg-forest relative isolate flex min-h-[min(88vh,720px)] flex-col overflow-hidden rounded-[28px]">
                <img
                    src="/images/hero-vertical-farm-1920.webp"
                    srcSet="/images/hero-vertical-farm-1280.webp 1280w, /images/hero-vertical-farm-1920.webp 1920w"
                    sizes="100vw"
                    alt={hero.imageAlt}
                    width={1920}
                    height={1280}
                    // The hero image is the LCP element, so it loads eagerly.
                    fetchPriority="high"
                    decoding="async"
                    className="absolute inset-0 z-0 size-full object-cover"
                />

                {/*
                    The photograph is bright end to end -- pale glazing above,
                    lime foliage throughout -- and the Bone headline sits right
                    on top of it, so it has to come down a long way.

                    Multiplying it into Forest rather than washing it over with
                    flat black is what makes that affordable: multiply scales the
                    photograph down instead of fading it toward a constant, so the
                    rows of channels stay legible as structure at a darkness a
                    flat scrim would have turned to mud. Measured over the real
                    pixels, this holds ~4.9:1 behind both the headline and the
                    body copy -- past AA -- while leaving roughly twice the
                    visible texture of an equivalent flat wash.
                */}
                <div aria-hidden className="bg-forest absolute inset-0 z-1 opacity-[.62] mix-blend-multiply" />

                {/*
                    The prototype's gradients, kept so the panel reads in the
                    brand greens, plus a top scrim.

                    That scrim is doing accessibility work, not styling. The
                    eyebrow is Tech Green -- a mid-luminance colour that cannot
                    reach 4.5:1 against anything but a near-dark backdrop -- and
                    it sits high in the frame, exactly where the photograph is
                    brightest. Rather than drop the accent to Bone or dim the
                    whole picture, the top half alone comes down; that band is
                    glazing and roof trusses, the least interesting part of the
                    shot, so the cost lands where there is least to lose.
                    Measured on the render, this holds the eyebrow at 4.8:1 and
                    every other element well past it.
                */}
                <div
                    aria-hidden
                    className="absolute inset-0 z-1"
                    style={{
                        background:
                            'linear-gradient(to bottom, color-mix(in srgb, var(--color-forest) 55%, transparent) 0%, transparent 50%),' +
                            'radial-gradient(120% 85% at 18% 0%, rgba(43,58,50,.13) 0%, transparent 62%),' +
                            'radial-gradient(90% 70% at 100% 100%, rgba(196,210,53,.16) 0%, transparent 58%),' +
                            'radial-gradient(70% 55% at 50% 120%, rgba(0,0,0,.3) 0%, transparent 70%),' +
                            'color-mix(in srgb, var(--color-forest) 14%, transparent)',
                    }}
                />

                <div className="relative z-2 flex flex-1 flex-col justify-center gap-9 px-6 pt-11 pb-14 sm:px-9 lg:pb-52">
                    <Link
                        href="/"
                        className="text-bone absolute top-6 left-6 z-4 flex items-center gap-2.5 sm:left-8"
                        aria-label="ROOTZ TECHNOLOGIES — home"
                    >
                        <RootzMark className="text-tech h-7 w-auto" />
                        <RootzWordmark className="h-4 w-auto" />
                    </Link>

                    <div className="flex flex-1 flex-col items-center justify-center gap-7 pt-24 text-center">
                        <div className="max-w-[760px]">
                            <span className="text-tech mb-5 inline-block text-[13px] font-medium tracking-[.26em]">{hero.eyebrow}</span>
                            <h1 className="text-bone mb-5 text-[clamp(2.625rem,5.6vw,4.5rem)] leading-[1.03] font-extrabold tracking-[-.02em] text-balance">
                                {hero.headingLead}{' '}
                                <span className="bg-tech text-forest inline-block -rotate-[1.5deg] rounded-[18px] px-5 pb-1.5 leading-[1.05]">
                                    {hero.headingAccent}
                                </span>
                            </h1>
                            <p className="text-bone/90 mx-auto max-w-[520px] text-[18.5px] leading-[1.55] [text-shadow:0_1px_12px_rgba(16,26,19,.55)]">
                                {hero.body}
                            </p>
                        </div>

                        {/* Decorative trust seal. */}
                        <div aria-hidden className="relative size-28 shrink-0">
                            <svg viewBox="0 0 124 124" className="animate-seal size-full">
                                <defs>
                                    <path id={sealPathId} d="M62,62 m-47,0 a47,47 0 1,1 94,0 a47,47 0 1,1 -94,0" />
                                </defs>
                                <circle cx="62" cy="62" r="60" fill="none" stroke="rgba(247,245,240,.16)" />
                                <circle cx="62" cy="62" r="34" fill="none" stroke="rgba(247,245,240,.16)" />
                                <text fill="rgba(247,245,240,.85)" fontSize="10.5" letterSpacing="2.4">
                                    <textPath href={`#${sealPathId}`}>{hero.sealText.repeat(2)}</textPath>
                                </text>
                            </svg>
                            <span className="bg-bone absolute top-1/2 left-1/2 flex size-12.5 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full">
                                <svg width="19" height="19" viewBox="0 0 20 20" fill="none">
                                    <path
                                        d="M5 15L15 5M15 5H7M15 5v8"
                                        stroke="var(--color-forest)"
                                        strokeWidth="1.8"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    />
                                </svg>
                            </span>
                        </div>
                    </div>

                    {/* Below lg the card sits in the flow; above it, it docks into the corner. */}
                    <LiveBatchCard batch={batch} className="w-full max-w-[320px] self-end lg:hidden" />
                </div>

                <div className="bg-bone absolute right-0 bottom-0 z-3 hidden rounded-tl-[30px] pt-4 pl-4 shadow-[0_30px_70px_-34px_rgba(0,0,0,.55)] lg:block">
                    <InverseCorner className="-top-6.5 right-0" />
                    <InverseCorner className="bottom-0 -left-6.5" />
                    <LiveBatchCard batch={batch} className="w-[296px] rounded-br-3xl" />
                </div>
            </div>
        </section>
    );
}
