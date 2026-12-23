import { useEffect, useMemo, useRef, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpen,
    CalendarCheck2,
    CornerDownLeft,
    Globe2,
    Landmark,
    LayoutGrid,
    LayoutPanelLeft,
    LoaderCircle,
    Mail,
    Search,
    SearchX,
    Trophy,
    Users,
    X,
} from 'lucide-react';
import { cn } from '@/lib/utils';

const groupIcons = {
    pages: LayoutPanelLeft,
    consultations: CalendarCheck2,
    messages: Mail,
    countries: Globe2,
    universities: Landmark,
    courses: BookOpen,
    stories: Trophy,
    services: LayoutGrid,
    admins: Users,
};

const MIN_LENGTH = 2;

/**
 * Live search in the admin top bar. Searches bookings, messages and website
 * content on the server, and the admin menu in the browser.
 * `pages`: [{ label, href }] from the sidebar menu.
 */
export default function AdminSearch({ pages = [] }) {
    const [query, setQuery] = useState('');
    const [serverGroups, setServerGroups] = useState([]);
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);
    const [open, setOpen] = useState(false);
    const [mobileOpen, setMobileOpen] = useState(false);
    const [highlight, setHighlight] = useState(0);
    const wrapperRef = useRef(null);
    const inputRef = useRef(null);
    const mobileInputRef = useRef(null);

    const term = query.trim();
    const ready = term.length >= MIN_LENGTH;

    // Search the server shortly after typing stops; cancel slower, older requests.
    useEffect(() => {
        if (!ready) {
            setServerGroups([]);
            setLoading(false);
            return undefined;
        }

        const controller = new AbortController();
        setLoading(true);
        const timer = setTimeout(async () => {
            try {
                const response = await fetch(`/admin/search?q=${encodeURIComponent(term)}`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error(response.statusText);
                const json = await response.json();
                setServerGroups(json.groups ?? []);
                setFailed(false);
            } catch (error) {
                if (error.name !== 'AbortError') setFailed(true);
            } finally {
                if (!controller.signal.aborted) setLoading(false);
            }
        }, 250);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [term]); // eslint-disable-line react-hooks/exhaustive-deps

    const groups = useMemo(() => {
        const lower = term.toLowerCase();
        const matchingPages = ready ? pages.filter((page) => page.label.toLowerCase().includes(lower)).slice(0, 5) : [];
        const pageGroup = matchingPages.length
            ? [{ key: 'pages', label: 'Admin pages', items: matchingPages.map((page) => ({ title: page.label, url: page.href })) }]
            : [];
        return [...pageGroup, ...serverGroups];
    }, [term, ready, pages, serverGroups]);

    const flatItems = useMemo(() => groups.flatMap((group) => group.items), [groups]);

    useEffect(() => setHighlight(0), [groups]);

    // Ctrl/⌘ + K or "/" focuses the search from anywhere.
    useEffect(() => {
        const onKey = (e) => {
            const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) || document.activeElement?.isContentEditable;
            if ((e.key === 'k' && (e.ctrlKey || e.metaKey)) || (e.key === '/' && !typing)) {
                e.preventDefault();
                if (window.matchMedia('(min-width: 768px)').matches) {
                    inputRef.current?.focus();
                    setOpen(true);
                } else {
                    setMobileOpen(true);
                }
            }
        };
        document.addEventListener('keydown', onKey);
        return () => document.removeEventListener('keydown', onKey);
    }, []);

    // Close the desktop dropdown on outside click.
    useEffect(() => {
        if (!open) return undefined;
        const onPointerDown = (e) => wrapperRef.current && !wrapperRef.current.contains(e.target) && setOpen(false);
        document.addEventListener('mousedown', onPointerDown);
        return () => document.removeEventListener('mousedown', onPointerDown);
    }, [open]);

    // Mobile search: focus the input and lock page scroll while open.
    useEffect(() => {
        if (!mobileOpen) return undefined;
        mobileInputRef.current?.focus();
        const previous = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        return () => {
            document.body.style.overflow = previous;
        };
    }, [mobileOpen]);

    // Close after any page visit.
    useEffect(
        () =>
            router.on('start', (event) => {
                if (event.detail.visit.only?.length) return;
                setOpen(false);
                setMobileOpen(false);
            }),
        [],
    );

    const go = (url) => {
        setOpen(false);
        setMobileOpen(false);
        setQuery('');
        inputRef.current?.blur();
        router.visit(url);
    };

    const onKeyDown = (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setOpen(true);
            setHighlight((index) => Math.min(index + 1, flatItems.length - 1));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setHighlight((index) => Math.max(index - 1, 0));
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (flatItems[highlight]) {
                go(flatItems[highlight].url);
            } else if (term) {
                go(`/admin/consultations?search=${encodeURIComponent(term)}`);
            }
        } else if (e.key === 'Escape') {
            setOpen(false);
            setMobileOpen(false);
            e.currentTarget.blur();
        }
    };

    const results = (
        <Results term={term} ready={ready} loading={loading} failed={failed} groups={groups} highlight={highlight} setHighlight={setHighlight} onChoose={go} />
    );

    const inputProps = {
        type: 'search',
        value: query,
        onChange: (e) => {
            setQuery(e.target.value);
            setOpen(true);
        },
        onKeyDown,
        placeholder: 'Search bookings, messages, courses…',
        'aria-label': 'Search the admin panel',
        role: 'combobox',
        'aria-expanded': open || mobileOpen,
        'aria-controls': 'admin-search-results',
        'aria-activedescendant': flatItems[highlight] ? `admin-search-item-${highlight}` : undefined,
        autoComplete: 'off',
    };

    return (
        <>
            {/* Tablet & desktop: inline field with a dropdown */}
            <div ref={wrapperRef} className="relative hidden w-full max-w-md md:block">
                <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input
                    ref={inputRef}
                    {...inputProps}
                    onFocus={() => setOpen(true)}
                    className="h-10 w-full rounded-lg border border-slate-200 bg-slate-50 pr-16 pl-9 text-sm placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/30 focus:outline-none [&::-webkit-search-cancel-button]:hidden"
                />
                <span className="pointer-events-none absolute top-1/2 right-2.5 flex -translate-y-1/2 items-center gap-1">
                    {loading ? (
                        <LoaderCircle className="h-4 w-4 animate-spin text-slate-400" />
                    ) : query ? null : (
                        <kbd className="rounded border border-slate-200 bg-white px-1.5 py-0.5 font-sans text-[10px] font-medium text-slate-400">Ctrl K</kbd>
                    )}
                </span>
                {query && !loading && (
                    <button
                        type="button"
                        onClick={() => {
                            setQuery('');
                            inputRef.current?.focus();
                        }}
                        className="absolute top-1/2 right-2 -translate-y-1/2 rounded p-1 text-slate-400 hover:text-slate-600"
                        aria-label="Clear search"
                    >
                        <X className="h-4 w-4" />
                    </button>
                )}

                {open && term && (
                    <div className="animate-toast-in absolute inset-x-0 top-full z-50 mt-2 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl lg:-right-24">
                        <div className="max-h-[70vh] overflow-y-auto">{results}</div>
                        <Footer />
                    </div>
                )}
            </div>

            {/* Phone: icon that opens a full-screen search */}
            <button
                type="button"
                onClick={() => setMobileOpen(true)}
                className="ml-auto rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand-700 md:hidden"
                aria-label="Search"
            >
                <Search className="h-5 w-5" />
            </button>

            {mobileOpen && (
                <div className="animate-fade-in fixed inset-0 z-50 flex flex-col bg-white md:hidden" role="dialog" aria-modal="true" aria-label="Search">
                    <div className="flex items-center gap-2 border-b border-slate-200 px-3 py-3">
                        <button
                            type="button"
                            onClick={() => setMobileOpen(false)}
                            className="rounded-lg p-2 text-slate-500 hover:bg-slate-100"
                            aria-label="Close search"
                        >
                            <ArrowLeft className="h-5 w-5" />
                        </button>
                        <div className="relative flex-1">
                            <input
                                ref={mobileInputRef}
                                {...inputProps}
                                className="h-11 w-full rounded-lg border border-slate-200 bg-slate-50 pr-9 pl-3 text-base placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/30 focus:outline-none [&::-webkit-search-cancel-button]:hidden"
                            />
                            {loading && <LoaderCircle className="absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 animate-spin text-slate-400" />}
                        </div>
                    </div>
                    <div className="flex-1 overflow-y-auto overscroll-contain">
                        {term ? (
                            results
                        ) : (
                            <p className="px-5 py-10 text-center text-sm text-slate-500">
                                Search bookings, messages, countries, universities, courses and more.
                            </p>
                        )}
                    </div>
                </div>
            )}
        </>
    );
}

function Results({ term, ready, loading, failed, groups, highlight, setHighlight, onChoose }) {
    if (!ready) {
        return <p className="px-4 py-6 text-center text-sm text-slate-500">Type at least {MIN_LENGTH} characters…</p>;
    }
    if (failed && !groups.length) {
        return <p className="px-4 py-6 text-center text-sm text-red-600">Search is not available right now. Please try again.</p>;
    }
    if (!groups.length) {
        return loading ? (
            <p className="flex items-center justify-center gap-2 px-4 py-8 text-sm text-slate-500">
                <LoaderCircle className="h-4 w-4 animate-spin" /> Searching…
            </p>
        ) : (
            <div className="px-4 py-8 text-center">
                <SearchX className="mx-auto h-8 w-8 text-slate-300" />
                <p className="mt-2 text-sm text-slate-600">
                    No results for “<span className="font-semibold">{term}</span>”
                </p>
            </div>
        );
    }

    let index = -1;

    return (
        <div id="admin-search-results" role="listbox" className="py-1">
            {groups.map((group) => {
                const Icon = groupIcons[group.key] ?? Search;
                return (
                    <div key={group.key} className="py-1">
                        <div className="flex items-center justify-between px-4 pt-2 pb-1">
                            <p className="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">{group.label}</p>
                            {group.all_url && (
                                <Link href={group.all_url} className="text-[11px] font-semibold text-brand-700 hover:underline">
                                    View all
                                </Link>
                            )}
                        </div>
                        {group.items.map((item) => {
                            index += 1;
                            const itemIndex = index;
                            const active = itemIndex === highlight;
                            return (
                                <button
                                    key={`${group.key}-${item.url}`}
                                    id={`admin-search-item-${itemIndex}`}
                                    type="button"
                                    role="option"
                                    aria-selected={active}
                                    onMouseEnter={() => setHighlight(itemIndex)}
                                    onMouseDown={(e) => e.preventDefault()}
                                    onClick={() => onChoose(item.url)}
                                    className={cn('flex w-full items-center gap-3 px-4 py-2 text-left', active ? 'bg-brand-50' : 'hover:bg-slate-50')}
                                >
                                    <span
                                        className={cn(
                                            'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg',
                                            active ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-500',
                                        )}
                                    >
                                        <Icon className="h-4 w-4" />
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate text-sm font-medium text-slate-800">
                                            <Highlighted text={item.title} term={term} />
                                        </span>
                                        {item.subtitle && (
                                            <span className="block truncate text-xs text-slate-500">
                                                <Highlighted text={item.subtitle} term={term} />
                                            </span>
                                        )}
                                    </span>
                                    {active && <CornerDownLeft className="hidden h-4 w-4 shrink-0 text-brand-600 md:block" />}
                                </button>
                            );
                        })}
                    </div>
                );
            })}
        </div>
    );
}

function Footer() {
    return (
        <div className="hidden items-center gap-4 border-t border-slate-100 bg-slate-50 px-4 py-2 text-[11px] text-slate-500 md:flex">
            <span>
                <kbd className="font-sans font-semibold">↑ ↓</kbd> to move
            </span>
            <span>
                <kbd className="font-sans font-semibold">Enter</kbd> to open
            </span>
            <span>
                <kbd className="font-sans font-semibold">Esc</kbd> to close
            </span>
        </div>
    );
}

/** Text with the searched part in bold. */
function Highlighted({ text, term }) {
    const value = String(text ?? '');
    const start = term ? value.toLowerCase().indexOf(term.toLowerCase()) : -1;
    if (start < 0) return value;
    const end = start + term.length;

    return (
        <>
            {value.slice(0, start)}
            <mark className="rounded-sm bg-amber-100 px-0.5 text-inherit">{value.slice(start, end)}</mark>
            {value.slice(end)}
        </>
    );
}
