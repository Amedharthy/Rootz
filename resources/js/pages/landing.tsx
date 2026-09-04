import AboutSection from '@/components/landing/about-section';
import ContactSection from '@/components/landing/contact-section';
import Hero from '@/components/landing/hero';
import HowItWorks from '@/components/landing/how-it-works';
import PartnerMarquee from '@/components/landing/partner-marquee';
import SiteFooter from '@/components/landing/site-footer';
import StatsBand from '@/components/landing/stats-band';
import { landingContent } from '@/data/landing-content';
import MarketingLayout from '@/layouts/marketing-layout';

export default function Landing() {
    const { meta, hero, partnersHeading, partners, howItWorks, stats, about, contact, liveBatch, footer } = landingContent;

    return (
        <MarketingLayout title={meta.title} description={meta.description}>
            <main id="main">
                <Hero hero={hero} batch={liveBatch} />
                <PartnerMarquee heading={partnersHeading} partners={partners} />
                <HowItWorks howItWorks={howItWorks} />
                <StatsBand stats={stats} />
                <AboutSection about={about} />
                <ContactSection contact={contact} />
            </main>
            <SiteFooter footer={footer} contact={contact} />
        </MarketingLayout>
    );
}
