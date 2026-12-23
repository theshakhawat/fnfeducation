import { useEffect, useRef, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { Clock, Mail, Menu, Phone, X } from 'lucide-react';
import Button from '@/Components/Button';
import Logo from '@/Components/Logo';
import { cn, isExternalUrl } from '@/lib/utils';

export default function Header() {
    const page = usePage();
    const { auth, site } = page.props;
    const url = page.url;
    const [open, setOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);
    const [menuTop, setMenuTop] = useState(64);
    const headerRef = useRef(null);

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    useEffect(() => router.on('start', () => setOpen(false)), []);

    useEffect(() => {
        if (!open) return undefined;
        // Open the panel right under the header, wherever the header currently sits.
        setMenuTop(Math.max(0, headerRef.current?.getBoundingClientRect().bottom ?? 64));
        const previous = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        const onKey = (e) => e.key === 'Escape' && setOpen(false);
        document.addEventListener('keydown', onKey);
        return () => {
            document.body.style.overflow = previous;
            document.removeEventListener('keydown', onKey);
        };
    }, [open]);

    const navLinks = site.navigation ?? [];
    const showButton = site.header_button_enabled && site.header_button_label && site.header_button_url;

    const isActive = (href) => !href.includes('#') && url.split('?')[0] === href;

    return (
        <>
            {/* Utility bar (Admin → Site Settings) */}
            {site.topbar_enabled && (
                <div className={cn('bg-navy-950 text-xs text-navy-100', site.topbar_note ? 'block' : 'hidden md:block')}>
                    <div className="mx-auto flex min-h-9 max-w-7xl items-center justify-center gap-4 px-4 py-2 sm:px-6 md:justify-between md:py-0 lg:px-8">
                        {site.topbar_note && (
                            <p className="truncate text-center font-medium text-white md:text-left">
                                {site.topbar_note_url ? (
                                    <a
                                        href={site.topbar_note_url}
                                        {...(isExternalUrl(site.topbar_note_url) ? { target: '_blank', rel: 'noopener noreferrer' } : {})}
                                        className="underline-offset-2 hover:underline"
                                    >
                                        {site.topbar_note}
                                    </a>
                                ) : (
                                    site.topbar_note
                                )}
                            </p>
                        )}
                        <div className="hidden shrink-0 items-center gap-5 md:flex">
                            <a href={`tel:${site.phone}`} className="inline-flex items-center gap-1.5 hover:text-white">
                                <Phone className="h-3.5 w-3.5" /> {site.phone}
                            </a>
                            <a href={`mailto:${site.email}`} className="hidden items-center gap-1.5 hover:text-white lg:inline-flex">
                                <Mail className="h-3.5 w-3.5" /> {site.email}
                            </a>
                            <span className="hidden items-center gap-1.5 text-navy-300 xl:inline-flex">
                                <Clock className="h-3.5 w-3.5" /> {site.office_hours}
                            </span>
                        </div>
                    </div>
                </div>
            )}

            <header
                ref={headerRef}
                className={cn(
                    'sticky top-0 z-40 border-b bg-white/95 backdrop-blur transition-shadow',
                    scrolled ? 'border-slate-200 shadow-sm' : 'border-transparent',
                )}
            >
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:h-20 lg:px-8">
                    <Link href="/" aria-label="FNF Education home">
                        <Logo />
                    </Link>

                    <nav className="hidden items-center xl:flex" aria-label="Main">
                        {navLinks.map((link) => (
                            <NavLink key={link.id} link={link} active={isActive(link.url)} className="rounded-lg px-2.5 py-2 text-sm font-medium" />
                        ))}
                    </nav>

                    <div className="flex items-center gap-2">
                        <div className="hidden items-center gap-2 sm:flex">
                            {auth.user && (
                                <Button href="/admin" variant="ghost" pill className="font-semibold! text-navy-800!">
                                    Admin panel
                                </Button>
                            )}
                            {showButton && <HeaderButton href={site.header_button_url} label={site.header_button_label} />}
                        </div>
                        <button
                            type="button"
                            onClick={() => setOpen((value) => !value)}
                            className="rounded-full p-2 text-navy-800 hover:bg-brand-50 hover:text-brand-600 xl:hidden"
                            aria-label={open ? 'Close menu' : 'Open menu'}
                            aria-expanded={open}
                        >
                            {open ? <X className="h-6 w-6" /> : <Menu className="h-6 w-6" />}
                        </button>
                    </div>
                </div>
            </header>

            {/* Mobile menu (outside <header>: its backdrop-filter would trap a fixed child) */}
            {open && (
                <div
                    className="animate-fade-in fixed inset-x-0 bottom-0 z-40 overflow-y-auto border-t border-slate-100 bg-white xl:hidden"
                    style={{ top: menuTop }}
                >
                    <nav className="flex flex-col gap-1 px-4 py-4" aria-label="Mobile">
                        {navLinks.map((link) => (
                            <NavLink
                                key={link.id}
                                link={link}
                                active={isActive(link.url)}
                                onClick={() => setOpen(false)}
                                className="rounded-lg px-3 py-3 text-base font-medium"
                            />
                        ))}
                    </nav>
                    <div className="grid gap-2 border-t border-slate-100 px-4 pt-4 pb-8">
                        {showButton && <HeaderButton href={site.header_button_url} label={site.header_button_label} size="lg" />}
                        {auth.user && (
                            <Button href="/admin" variant="secondary" size="lg" pill>
                                Admin panel
                            </Button>
                        )}
                    </div>
                </div>
            )}
        </>
    );
}

/** The call-to-action button; outside links open in a new tab. */
function HeaderButton({ href, label, size }) {
    const external = isExternalUrl(href);
    return (
        <Button href={href} external={external} size={size} pill>
            {label}
        </Button>
    );
}

/** Outside links and hash links ("/#section") use a plain anchor; site pages use Inertia links. */
function NavLink({ link, active, className, onClick }) {
    const classes = cn(
        className,
        'relative font-semibold transition-colors',
        active
            ? 'text-brand-600 xl:after:absolute xl:after:inset-x-2.5 xl:after:-bottom-[22px] xl:after:h-[3px] xl:after:rounded-full xl:after:bg-brand-600'
            : 'text-navy-800 hover:text-brand-600',
    );

    const external = isExternalUrl(link.url);
    const newTab = external || link.open_in_new_tab;

    if (newTab || link.url.includes('#')) {
        return (
            <a href={link.url} className={classes} onClick={onClick} target={newTab ? '_blank' : undefined} rel={newTab ? 'noopener noreferrer' : undefined}>
                {link.label}
            </a>
        );
    }

    return (
        <Link href={link.url} className={classes}>
            {link.label}
        </Link>
    );
}
