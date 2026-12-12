import { RootzMark, RootzWordmark } from '@/components/landing/brand-mark';
import { cn } from '@/lib/utils';
import { type Flash } from '@/types/demo';
import { Head, Link, usePage } from '@inertiajs/react';
import { Building2, LayoutDashboard, type LucideIcon, Menu, Sparkles, Sprout, TriangleAlert, X } from 'lucide-react';
import { type PropsWithChildren, useEffect, useRef, useState } from 'react';

interface NavItem {
    label: string;
    href: string;
    icon: LucideIcon;
    isActive: (path: string) => boolean;
    badge?: string;
    /** A full page load: for anchors, and for crossing between /farm and /client. */
    plain?: boolean;
}

const NAV: NavItem[] = [
    { label: 'Overview', href: '/farm', icon: LayoutDashboard, isActive: (path) => path === '/farm' },
    { label: 'Batches', href: '/farm/batches', icon: Sprout, isActive: (path) => path.startsWith('/farm/batches') },
    { label: 'Alerts', href: '/farm#alerts', icon: TriangleAlert, isActive: () => false, plain: true },
    { label: 'Rootz AI', href: '/farm/ai', icon: Sparkles, isActive: (path) => path === '/farm/ai', badge: 'Preview' },
    { label: 'Client portal', href: '/client', icon: Building2, isActive: (path) => path.startsWith('/client'), plain: true },
];

interface DemoShellProps {
    title: string;
    /** Who the sidebar says is signed in. Never a person's name. */
    user: string;
    theme?: 'dark' | 'light';
}

/** The frame around both dashboards: sidebar (a drawer below 820px), messages and the prototype label. */
export default function DemoShell({ title, user, theme = 'dark', children }: PropsWithChildren<DemoShellProps>) {
    const { url } = usePage();
    const path = url.split(/[?#]/)[0];
    const isDark = theme === 'dark';

    const [menuOpen, setMenuOpen] = useState(false);
    const openButton = useRef<HTMLButtonElement>(null);
    const closeButton = useRef<HTMLButtonElement>(null);

    useEffect(() => setMenuOpen(false), [url]);

    useEffect(() => {
        if (!menuOpen) {
            return;
        }

        const returnTo = openButton.current;
        const onKeyDown = (event: KeyboardEvent) => event.key === 'Escape' && setMenuOpen(false);

        closeButton.current?.focus();
        document.addEventListener('keydown', onKeyDown);

        return () => {
            document.removeEventListener('keydown', onKeyDown);
            returnTo?.focus();
        };
    }, [menuOpen]);

    return (
        <>
            <Head title={title}>
                <meta name="robots" content="noindex, nofollow" />
                <meta name="theme-color" content="#141b18" />
                <style>{`html,body{background-color:${isDark ? '#1c2521' : '#f7f5f0'}}`}</style>
            </Head>

            <a
                href="#main"
                className="focus:bg-tech focus:text-forest sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[70] focus:rounded-full focus:px-5 focus:py-3 focus:font-semibold"
            >
                Skip to content
            </a>

            <header className="bg-forest-deep text-bone border-bone/10 sticky top-0 z-40 flex items-center gap-3 border-b px-4 py-2.5 min-[820px]:hidden">
                <button
                    ref={openButton}
                    type="button"
                    onClick={() => setMenuOpen(true)}
                    aria-expanded={menuOpen}
                    aria-controls="demo-menu"
                    aria-label="Open menu"
                    className="border-bone/20 flex size-11 items-center justify-center rounded-xl border"
                >
                    <Menu className="size-5" />
                </button>
                <RootzMark className="text-tech h-6 w-auto" />
                <RootzWordmark className="h-3.5 w-auto" title="ROOTZ" />
            </header>

            {menuOpen && <div aria-hidden onClick={() => setMenuOpen(false)} className="fixed inset-0 z-50 bg-black/60 min-[820px]:hidden" />}

            <aside
                id="demo-menu"
                className={cn(
                    'bg-forest-deep text-bone border-bone/10 fixed inset-y-0 left-0 z-60 flex w-[248px] flex-col border-r transition-[translate,visibility] duration-200 motion-reduce:transition-none',
                    'min-[820px]:visible min-[820px]:translate-x-0',
                    menuOpen ? 'visible translate-x-0' : 'invisible -translate-x-full',
                )}
            >
                <div className="flex items-center gap-2.5 px-5 pt-5 pb-4">
                    <RootzMark className="text-tech h-7 w-auto" />
                    <RootzWordmark className="h-4 w-auto" title="ROOTZ" />
                    <button
                        ref={closeButton}
                        type="button"
                        onClick={() => setMenuOpen(false)}
                        aria-label="Close menu"
                        className="ml-auto flex size-11 items-center justify-center rounded-xl min-[820px]:hidden"
                    >
                        <X className="size-5" />
                    </button>
                </div>

                <nav aria-label="Demo" className="flex flex-1 flex-col gap-1 overflow-y-auto px-3 py-2">
                    {NAV.map(({ label, href, icon: Icon, isActive, badge, plain }) => {
                        const active = isActive(path);
                        // Basic Auth credentials are scoped by path, so moving
                        // between the dashboards has to be a real navigation.
                        const Anchor = plain || !path.startsWith('/farm') ? 'a' : Link;

                        return (
                            <Anchor
                                key={href}
                                href={href}
                                onClick={() => setMenuOpen(false)}
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3 text-[15px]',
                                    active ? 'bg-tech/12 text-tech font-semibold' : 'text-bone/80 hover:bg-bone/8 hover:text-bone',
                                )}
                            >
                                <Icon className="size-[18px] shrink-0" aria-hidden />
                                {label}
                                {badge && (
                                    <span className="border-bone/30 text-bone/80 ml-auto rounded-full border px-2 py-0.5 text-xs">{badge}</span>
                                )}
                            </Anchor>
                        );
                    })}
                </nav>

                <div className="border-bone/10 flex items-center gap-3 border-t px-5 py-4 text-sm">
                    <span aria-hidden className="bg-tech/15 text-tech flex size-8 items-center justify-center rounded-full text-sm font-semibold">
                        {user.charAt(0)}
                    </span>
                    <span className="text-bone/80">{user}</span>
                </div>
            </aside>

            <div className={cn('flex min-h-svh flex-col font-sans min-[820px]:pl-[248px]', isDark ? 'bg-forest text-bone' : 'bg-bone text-ink')}>
                <main id="main" className="mx-auto w-full max-w-[1320px] flex-1 px-4 pt-6 pb-10 sm:px-6">
                    {children}
                </main>
                <footer
                    className={cn(
                        'mx-auto flex w-full max-w-[1320px] flex-wrap justify-between gap-2 px-4 pb-6 text-sm sm:px-6',
                        isDark ? 'text-bone/75' : 'text-stone',
                    )}
                >
                    <span>Prototype · demo data</span>
                    <a href="/" className="underline underline-offset-4">
                        rootz.om
                    </a>
                </footer>
            </div>

            <Toast />
        </>
    );
}

/** One-off messages flashed by the server after a save. */
function Toast() {
    const { flash } = usePage<{ flash: Flash }>().props;
    const [message, setMessage] = useState<string | null>(null);

    // Depends on the flash object, not its text, so saving twice shows twice.
    useEffect(() => {
        setMessage(flash?.message ?? null);
        const timer = window.setTimeout(() => setMessage(null), 4000);

        return () => window.clearTimeout(timer);
    }, [flash]);

    return (
        <div role="status" className="pointer-events-none fixed inset-x-4 bottom-6 z-[80] flex justify-center">
            {message && <p className="bg-tech text-forest rounded-full px-5 py-3 text-sm font-semibold shadow-lg">{message}</p>}
        </div>
    );
}
