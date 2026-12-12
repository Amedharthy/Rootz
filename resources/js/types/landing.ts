/** Shapes for the landing page copy in `@/data/landing-content`. */

export type StepIcon = 'sense' | 'analyze' | 'grow' | 'trace';

export interface HowItWorksStep {
    number: string;
    title: string;
    body: string;
    icon: StepIcon;
}

export interface Stat {
    value: string;
    label: string;
}

export interface SensorReading {
    label: string;
    value: string;
    unit?: string;
    /** Renders the value in Tech Green to mark it as within its optimal range. */
    highlight?: boolean;
}

export interface LiveBatch {
    site: string;
    status: string;
    batch: string;
    progressLabel: string;
    progressNote: string;
    /** 0-100. Drives the conic-gradient dial. */
    progressPercent: number;
    readings: SensorReading[];
}

export interface SocialLink {
    label: string;
    href: string;
}

export interface LandingContent {
    meta: {
        title: string;
        description: string;
    };
    hero: {
        eyebrow: string;
        headingLead: string;
        /** Set in the Tech Green pill at the end of the headline. */
        headingAccent: string;
        body: string;
        /** Repeated around the rotating seal, so it should end with a separator. */
        sealText: string;
        imageAlt: string;
    };
    partnersHeading: string;
    /** Empty hides the marquee entirely. */
    partners: string[];
    howItWorks: {
        eyebrow: string;
        heading: string;
        steps: HowItWorksStep[];
    };
    /** Empty hides the stat band entirely. */
    stats: Stat[];
    about: {
        eyebrow: string;
        statement: string;
        body: string[];
        imageAlt: string;
    };
    contact: {
        eyebrow: string;
        heading: string;
        body: string;
        email: string;
        /** Empty hides the phone line. */
        phone: string;
        address: string;
    };
    liveBatch: LiveBatch;
    footer: {
        tagline: string;
        /** Empty hides the follow column. */
        social: SocialLink[];
        legal: string;
        note: string;
    };
}
