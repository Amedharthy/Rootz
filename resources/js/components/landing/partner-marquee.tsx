interface PartnerMarqueeProps {
    heading: string;
    partners: string[];
}

/**
 * Scrolling band of partner names.
 *
 * Renders nothing when the list is empty, which is the current state -- the
 * source prototype was populated with invented restaurant names, and showing
 * fabricated client names on a live site implies endorsements that do not
 * exist. Add real names to `landingContent.partners` to bring the band back.
 *
 * The list is duplicated so the -50% translation loops seamlessly; the copy is
 * hidden from assistive tech so the names are not announced twice.
 */
export default function PartnerMarquee({ heading, partners }: PartnerMarqueeProps) {
    if (partners.length === 0) {
        return null;
    }

    const track = (
        <ul className="flex shrink-0 items-center gap-14 pr-14">
            {partners.map((partner) => (
                <li key={partner} className="text-stone-dim text-[17px] font-semibold whitespace-nowrap">
                    {partner}
                </li>
            ))}
        </ul>
    );

    return (
        <section className="mx-auto mt-6 max-w-[1220px] px-6" aria-label={heading}>
            <p className="text-stone-dim mb-5 text-center text-[11px] font-medium tracking-[.22em]">{heading}</p>
            <div className="overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_14%,#000_86%,transparent)]">
                <div className="animate-marquee flex w-max">
                    {track}
                    <div aria-hidden>{track}</div>
                </div>
            </div>
        </section>
    );
}
