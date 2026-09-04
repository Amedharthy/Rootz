import { Head } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';

interface MarketingLayoutProps {
    title: string;
    description: string;
}

/**
 * Shell for the public marketing pages.
 *
 * The starter kit ships a dark mode that writes a `dark` class onto the root
 * element from localStorage. The ROOTZ landing page is light-only by design,
 * so this layout paints its own ground rather than inheriting `bg-background`
 * -- otherwise a visitor who had toggled dark mode in the dashboard would get
 * a black page behind the brand colours. The inline rule covers `html` too, so
 * overscroll on iOS shows bone rather than the theme colour.
 */
export default function MarketingLayout({ title, description, children }: PropsWithChildren<MarketingLayoutProps>) {
    return (
        <>
            <Head title={title}>
                <meta name="description" content={description} />
                <meta property="og:title" content={`${title} — ROOTZ TECHNOLOGIES`} />
                <meta property="og:description" content={description} />
                <meta property="og:type" content="website" />
                <meta name="theme-color" content="#1c2521" />
                <style>{'html,body{background-color:#f7f5f0}'}</style>
            </Head>

            <a
                href="#main"
                className="focus:bg-forest focus:text-bone sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:rounded-full focus:px-5 focus:py-3 focus:text-sm focus:font-semibold"
            >
                Skip to content
            </a>

            <div className="bg-bone text-ink min-h-screen font-sans antialiased">{children}</div>
        </>
    );
}
