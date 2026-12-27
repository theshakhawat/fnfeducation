import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { Head, Link, router, usePage, usePoll } from '@inertiajs/react';
import {
    AtSign,
    Bell,
    Mail,
    Blocks,
    BookOpen,
    CalendarCheck2,
    ChevronDown,
    ExternalLink,
    Globe2,
    Landmark,
    LayoutDashboard,
    LayoutGrid,
    LayoutList,
    Trophy,
    LogOut,
    Menu,
    PanelTop,
    Settings,
    SlidersHorizontal,
    Share2,
    Users,
    ChartNoAxesColumn,
    X,
} from 'lucide-react';
import Dropdown from '@/Components/Dropdown';
import AdminSearch from '@/Components/AdminSearch';
import Logo from '@/Components/Logo';
import NotificationBell from '@/Components/NotificationBell';
import Toast from '@/Components/Toast';
import { cn, initials } from '@/lib/utils';

const navigation = [
    {
        heading: 'Overview',
        items: [
            { label: 'Dashboard', href: '/admin', icon: LayoutDashboard, exact: true },
            { label: 'Visitors', href: '/admin/visitors', icon: ChartNoAxesColumn },
        ],
    },
    {
        heading: 'Management',
        items: [
            { label: 'Consultations', href: '/admin/consultations', icon: CalendarCheck2, badgeKey: 'pendingConsultations' },
            { label: 'Messages', href: '/admin/messages', icon: Mail, badgeKey: 'unreadMessages' },
            { label: 'Notifications', href: '/admin/notifications', icon: Bell },
            { label: 'Admins', href: '/admin/users', icon: Users },
        ],
    },
    {
        heading: 'Catalog',
        items: [
            { label: 'Countries', href: '/admin/countries', icon: Globe2 },
            { label: 'Universities', href: '/admin/universities', icon: Landmark },
            { label: 'Courses', href: '/admin/courses', icon: BookOpen },
        ],
    },
    {
        heading: 'Website',
        items: [
            { label: 'Services', href: '/admin/services', icon: LayoutGrid },
            { label: 'Success Stories', href: '/admin/success-stories', icon: Trophy },
        ],
    },
    {
        heading: 'Customization',
        items: [
            { label: 'Homepage Banner', href: '/admin/home-banner', icon: PanelTop },
            { label: 'Homepage Sections', href: '/admin/home-sections', icon: LayoutList },
            { label: 'Page Blocks', href: '/admin/page-blocks', icon: Blocks },
            { label: 'Navbar', href: '/admin/navbar', icon: Menu },
            { label: 'Social Links', href: '/admin/social-links', icon: Share2 },
            { label: 'General Settings', href: '/admin/general-settings', icon: SlidersHorizontal },
            { label: 'Site Settings', href: '/admin/settings', icon: Settings },
            { label: 'Mail Settings', href: '/admin/mail-settings', icon: AtSign },
        ],
    },
];

/** Every sidebar link, for searching the admin pages. */
const searchPages = navigation.flatMap((group) => group.items.map(({ label, href }) => ({ label, href })));

export default function AdminLayout({ title, children }) {
    const { auth, admin, site } = usePage().props;
    const [sidebarOpen, setSidebarOpen] = useState(false);

    // Refresh the notification bell and sidebar counts in the background.
    usePoll(30000, { only: ['admin'] });

    // Close the mobile drawer on navigation (not on background refreshes) and with the Escape key.
    useEffect(() => router.on('start', (event) => !event.detail.visit.only?.length && setSidebarOpen(false)), []);

    useEffect(() => {
        if (!sidebarOpen) return undefined;

        const onKey = (e) => e.key === 'Escape' && setSidebarOpen(false);
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', onKey);

        return () => {
            document.body.style.overflow = previousOverflow;
            document.removeEventListener('keydown', onKey);
        };
    }, [sidebarOpen]);

    return (
        <div className="min-h-screen bg-surface">
            <Head title={title} />
            <Toast />

            {/* Mobile overlay */}
            {sidebarOpen && (
                <div className="animate-fade-in fixed inset-0 z-40 bg-slate-900/60 lg:hidden" onClick={() => setSidebarOpen(false)} aria-hidden="true" />
            )}

            <Sidebar open={sidebarOpen} onClose={() => setSidebarOpen(false)} counts={admin ?? {}} />

            <div className="flex min-h-screen min-w-0 flex-col lg:pl-72">
                <Topbar title={title} user={auth.user} notifications={admin?.notifications} onMenu={() => setSidebarOpen(true)} />

                <main className="mx-auto w-full max-w-7xl min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">{children}</main>

                <footer className="px-4 py-4 text-center text-xs text-slate-400 sm:px-6 lg:px-8">
                    © {new Date().getFullYear()} {site?.general?.site_name ?? 'FNF Education'}. All rights reserved.
                </footer>
            </div>
        </div>
    );
}

const SIDEBAR_SCROLL_KEY = 'admin-sidebar-scroll';

function Sidebar({ open, onClose, counts }) {
    // Each admin page renders its own layout, so keep the menu's scroll position between pages.
    const navRef = useRef(null);
    const rememberScroll = (e) => sessionStorage.setItem(SIDEBAR_SCROLL_KEY, String(e.currentTarget.scrollTop));

    useLayoutEffect(() => {
        const saved = Number(sessionStorage.getItem(SIDEBAR_SCROLL_KEY));
        if (navRef.current && saved) {
            navRef.current.scrollTop = saved;
        }
    }, []);

    const { url } = usePage();
    const path = url.split('?')[0];

    const isActive = (item) => (item.exact ? path === item.href : path === item.href || path.startsWith(`${item.href}/`));

    return (
        <aside
            className={cn(
                'fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col border-r border-slate-200 bg-white text-slate-700 shadow-xl transition-transform duration-300 ease-out lg:translate-x-0 lg:shadow-none',
                open ? 'translate-x-0' : '-translate-x-full',
            )}
            aria-label="Sidebar"
        >
            <div className="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 px-5">
                <Link href="/admin">
                    <Logo />
                </Link>
                <button
                    type="button"
                    onClick={onClose}
                    className="rounded-lg p-1.5 text-slate-500 hover:bg-brand-100 hover:text-brand-700 lg:hidden"
                    aria-label="Close sidebar"
                >
                    <X className="h-5 w-5" />
                </button>
            </div>

            <nav ref={navRef} onScroll={rememberScroll} className="scrollbar-thin flex-1 space-y-6 overflow-y-auto px-3 py-5">
                {navigation.map((group) => (
                    <div key={group.heading}>
                        <p className="mb-2 px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">{group.heading}</p>
                        <ul className="space-y-1">
                            {group.items.map((item) => {
                                const active = isActive(item);
                                const badge = item.badgeKey ? counts[item.badgeKey] : 0;

                                return (
                                    <li key={item.href}>
                                        <Link
                                            href={item.href}
                                            className={cn(
                                                'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                                                active
                                                    ? 'bg-brand-600 text-white shadow-sm shadow-brand-600/30'
                                                    : 'text-slate-600 hover:bg-brand-50 hover:text-brand-700',
                                            )}
                                        >
                                            <item.icon className={cn('h-5 w-5 shrink-0', active ? 'text-white' : 'text-brand-600')} />
                                            <span className="flex-1 truncate">{item.label}</span>
                                            {badge > 0 && (
                                                <span className="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold text-amber-950">{badge}</span>
                                            )}
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                    </div>
                ))}
            </nav>

            <div className="border-t border-slate-200 p-4">
                <Link
                    href="/"
                    className="flex items-center justify-center gap-2 rounded-lg border border-brand-200 bg-white px-3 py-2.5 text-sm font-medium text-brand-700 transition hover:bg-brand-50"
                >
                    <ExternalLink className="h-4 w-4" /> Visit website
                </Link>
            </div>
        </aside>
    );
}

function Topbar({ title, user, notifications, onMenu }) {
    return (
        <header className="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-3 border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
            <button
                type="button"
                onClick={onMenu}
                className="-ml-1 rounded-lg p-2 text-slate-600 hover:bg-brand-50 hover:text-brand-700 lg:hidden"
                aria-label="Open sidebar"
            >
                <Menu className="h-5 w-5" />
            </button>

            <h2 className="min-w-0 truncate text-base font-semibold text-slate-800 md:hidden">{title}</h2>

            <AdminSearch pages={searchPages} />

            <div className="ml-auto flex items-center gap-1 sm:gap-2">
                <NotificationBell unread={notifications?.unread ?? 0} latest={notifications?.latest ?? []} />

                <Dropdown
                    trigger={
                        <button type="button" className="flex items-center gap-2 rounded-lg p-1 pr-2 hover:bg-slate-100">
                            <span className="flex h-8 w-8 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white">
                                {initials(user?.name)}
                            </span>
                            <span className="hidden text-left sm:block">
                                <span className="block max-w-32 truncate text-sm font-semibold text-slate-800">{user?.name}</span>
                                <span className="block text-[11px] text-brand-600">Administrator</span>
                            </span>
                            <ChevronDown className="hidden h-4 w-4 text-slate-400 sm:block" />
                        </button>
                    }
                >
                    <div className="border-b border-slate-100 px-4 py-3">
                        <p className="truncate text-sm font-semibold text-slate-800">{user?.name}</p>
                        <p className="truncate text-xs text-slate-500">{user?.email}</p>
                    </div>
                    <Link href={`/admin/users/${user?.id}/edit`} className="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-brand-50">
                        <Users className="h-4 w-4 text-slate-400" /> My profile
                    </Link>
                    <Link href="/" className="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-brand-50">
                        <ExternalLink className="h-4 w-4 text-slate-400" /> Visit website
                    </Link>
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        className="flex w-full items-center gap-2 border-t border-slate-100 px-4 py-2.5 text-left text-sm text-red-600 hover:bg-red-50"
                    >
                        <LogOut className="h-4 w-4" /> Log out
                    </Link>
                </Dropdown>
            </div>
        </header>
    );
}
