import { type LandingContent } from '@/types/landing';

/*
 * ---------------------------------------------------------------------------
 * ROOTZ landing page copy
 * ---------------------------------------------------------------------------
 * All page text lives here so copy edits never require touching a component.
 *
 * !! BEFORE THIS GOES LIVE !!
 * The source design was a prototype populated with fictional United States
 * placeholder content -- a Brooklyn address, a reserved 555 phone number and
 * invented restaurant names. ROOTZ TECHNOLOGIES is an Omani company, so none
 * of that could be carried over. Every value below that still needs a real
 * one is marked `TODO`. Search this file for "TODO" to find them all.
 *
 * Two of them matter more than the rest:
 *   - `partners`: publishing client names implies endorsement. The list is
 *     empty, and the marquee hides itself while it stays empty. Only add
 *     names you have permission to display.
 *   - `stats`: these are unverified marketing claims. Confirm each figure
 *     before publishing, or drop the band by emptying the array.
 */

export const landingContent: LandingContent = {
    meta: {
        title: 'Smart hydroponic farming',
        description:
            'ROOTZ TECHNOLOGIES grows lettuce in controlled-environment farms, run by sensors and tuned by data. Every batch carries the record of exactly how it grew.',
    },

    hero: {
        eyebrow: 'SMART HYDROPONIC FARMING',
        headingLead: 'Grown in data. Harvested at',
        headingAccent: 'peak.',
        body: 'Sensor-run farms inside the city they feed. Every head of lettuce carries the record of exactly how it grew.',
        sealText: '100% TRACEABLE PRODUCE · ',
        imageAlt: 'Tiered hydroponic growing channels running the length of a ROOTZ greenhouse',
    },

    // TODO: replace with real partners, and only with their permission.
    // The marquee renders nothing while this is empty.
    partnersHeading: "CONNECTING THE REGION'S BEST KITCHENS TO THEIR GROWERS",
    partners: [],

    howItWorks: {
        eyebrow: 'HOW IT WORKS',
        heading: 'From sensor to salad, in four steps.',
        steps: [
            {
                number: '01',
                title: 'Sense',
                body: 'Probes in every channel read EC, pH, temperature and light — once a minute, around the clock.',
                icon: 'sense',
            },
            {
                number: '02',
                title: 'Analyze',
                body: 'Models watch every reading and flag drift hours before it would touch the crop.',
                icon: 'analyze',
            },
            {
                number: '03',
                title: 'Grow',
                body: 'Dosing, climate and light adjust automatically. Crops hit harvest weight in 45 days, every cycle.',
                icon: 'grow',
            },
            {
                number: '04',
                title: 'Trace',
                body: 'A QR code on every case opens the batch record — the exact conditions this crop grew in.',
                icon: 'trace',
            },
        ],
    },

    // TODO: confirm every figure before publishing. Empty the array to hide the band.
    stats: [
        { value: '12', label: 'CONTROLLED-ENVIRONMENT FARMS' },
        { value: '98%', label: 'LESS WATER THAN FIELD' },
        { value: '45', label: 'DAYS SEED TO HARVEST' },
        { value: '100%', label: 'TRACEABLE BATCHES' },
    ],

    about: {
        eyebrow: 'ABOUT ROOTZ',
        statement: 'We grow produce inside the city it feeds — hydroponic farms run by sensors, tuned by data, and open for anyone to inspect.',
        // TODO: confirm the water figure and farm count against real operating data.
        body: [
            'Field agriculture spends 250 litres of water and two weeks of trucking on a single head of lettuce. Ours grows twenty minutes from the kitchen that serves it, on 2% of the water, under conditions we can prove.',
            'ROOTZ runs controlled-environment farms where every batch is monitored minute-by-minute, diagnosed by our crop-health models, and delivered with its full environmental record attached.',
        ],
        imageAlt: 'A just-pulled head of lettuce held above its growing channel, roots still intact',
    },

    contact: {
        eyebrow: 'CONTACT',
        heading: 'Talk to Rootz.',
        body: 'Sourcing for a kitchen, opening a farm partnership, or just curious how your salad grew — we answer everything.',
        // TODO: replace all three with real, publishable details.
        // Deliberately NOT using the founder's mobile from the business card:
        // publishing a personal number invites spam and robocalls.
        email: 'hello@rootz.om',
        phone: '+968 0000 0000',
        address: 'Sultanate of Oman',
    },

    // A demonstration batch shown in the hero. Static by design -- the source
    // prototype labelled its sensor data as mock, and nothing here is wired to
    // a real telemetry feed.
    liveBatch: {
        site: 'FARM 01',
        status: 'CLIMATE OK',
        batch: 'Batch #142 · Butterhead',
        progressLabel: 'Day 22 / 45',
        progressNote: '49% to harvest',
        progressPercent: 49,
        readings: [
            { label: 'EC', value: '1.82', highlight: true },
            { label: 'PH', value: '6.08', highlight: true },
            { label: 'HEALTH', value: '96', highlight: true },
            { label: 'AIR', value: '22.1', unit: '°C' },
            { label: 'WATER', value: '19.2', unit: '°C', highlight: true },
            { label: 'RH', value: '62', unit: '%' },
        ],
    },

    footer: {
        tagline: 'Smart hydroponic farming. Grown in data, harvested at peak.',
        // TODO: add real profile URLs, or remove the entries entirely.
        social: [],
        legal: `© ${new Date().getFullYear()} ROOTZ TECHNOLOGIES`,
        note: 'SENSOR DATA SHOWN IS ILLUSTRATIVE',
    },
};
