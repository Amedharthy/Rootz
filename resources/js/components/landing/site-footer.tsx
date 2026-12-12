import { RootzMark, RootzWordmark } from '@/components/landing/brand-mark';
import { type LandingContent } from '@/types/landing';

/*
 * The source prototype's "Pages" column linked to a farms dashboard and a
 * client portal that do not exist. Rather than drop the column and leave the
 * site with no navigation at all, it now holds the page's own section anchors
 * -- which the design already defined ids for but never linked to.
 */
const SECTIONS = [
    { label: 'How it works', href: '#how' },
    { label: 'About', href: '#about' },
    { label: 'Contact', href: '#contact' },
];

interface SiteFooterProps {
    footer: LandingContent['footer'];
    contact: LandingContent['contact'];
}

export default function SiteFooter({ footer, contact }: SiteFooterProps) {
    return (
        <footer className="bg-ink px-6 pt-14 pb-6.5 text-[#c9c5ba]">
            <div className="mx-auto max-w-[1220px]">
                <div className="grid gap-9 sm:grid-cols-2 lg:grid-cols-[repeat(auto-fit,minmax(200px,1fr))]">
                    <div className="max-w-[280px]">
                        <div className="mb-3.5 flex items-center gap-2.5">
                            <RootzMark className="text-tech h-6 w-auto" />
                            <RootzWordmark className="text-bone h-3.5 w-auto" />
                        </div>
                        <p className="text-[13.5px] leading-[1.6] text-[#b0aca1]">{footer.tagline}</p>
                    </div>

                    <nav aria-label="Footer">
                        <h2 className="mb-3.5 text-[11px] font-medium tracking-[.2em] text-[#a5a196]">SECTIONS</h2>
                        <ul className="flex flex-col gap-2.5 text-sm">
                            {SECTIONS.map((section) => (
                                <li key={section.href}>
                                    <a href={section.href} className="hover:text-tech text-[#e8e5dc]">
                                        {section.label}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </nav>

                    <div>
                        <h2 className="mb-3.5 text-[11px] font-medium tracking-[.2em] text-[#a5a196]">CONTACT</h2>
                        <address className="flex flex-col gap-2.5 text-sm not-italic">
                            <a href={`mailto:${contact.email}`} className="hover:text-tech text-[#e8e5dc]">
                                {contact.email}
                            </a>
                            {contact.phone && (
                                <a href={`tel:${contact.phone.replace(/\s/g, '')}`} className="hover:text-tech text-[#e8e5dc]">
                                    {contact.phone}
                                </a>
                            )}
                            <span>{contact.address}</span>
                        </address>
                    </div>

                    {footer.social.length > 0 && (
                        <nav aria-label="Social">
                            <h2 className="mb-3.5 text-[11px] font-medium tracking-[.2em] text-[#a5a196]">FOLLOW</h2>
                            <ul className="flex flex-col gap-2.5 text-sm">
                                {footer.social.map((link) => (
                                    <li key={link.href}>
                                        <a href={link.href} rel="noopener noreferrer" target="_blank" className="hover:text-tech text-[#e8e5dc]">
                                            {link.label}
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        </nav>
                    )}
                </div>

                <div className="border-bone/12 mt-11 flex flex-wrap justify-between gap-2.5 border-t pt-5 text-xs text-[#a5a196]">
                    <span>{footer.legal}</span>
                    <span>{footer.note}</span>
                </div>
            </div>
        </footer>
    );
}
