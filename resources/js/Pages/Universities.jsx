import { useEffect, useRef, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { BookOpen, ChevronRight, Landmark, MapPin, Search, Trophy, X } from 'lucide-react';
import EmptyState from '@/Components/EmptyState';
import Pagination from '@/Components/Pagination';
import CallToAction from '@/Components/Site/CallToAction';
import SiteLayout from '@/Layouts/SiteLayout';
import { cleanQuery, flagUrl } from '@/lib/site';
import { cn } from '@/lib/utils';

export default function Universities({ universities, countries, filters, destinations }) {
    const [search, setSearch] = useState(filters.search ?? '');
    const firstRender = useRef(true);

    const visit = (values) =>
        router.get('/universities', cleanQuery({ search, country: filters.country, ...values }), { preserveState: true, preserveScroll: true, replace: true });

    // Debounced search as you type.
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return undefined;
        }
        const timer = setTimeout(() => visit({ search }), 350);
        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const total = countries.reduce((sum, country) => sum + country.universities_count, 0);

    return (
        <SiteLayout
            title="Universities"
            description="Explore the universities FNF Education works with in the UK, Australia, Canada, the USA and more."
            destinations={destinations}
        >
            <section className="bg-linear-to-br from-navy-950 via-navy-900 to-navy-700">
                <div className="mx-auto max-w-7xl px-4 pt-10 pb-20 sm:px-6 lg:px-8 lg:pt-14">
                    <nav className="flex items-center gap-1.5 text-sm text-navy-300" aria-label="Breadcrumb">
                        <Link href="/" className="hover:text-white">
                            Home
                        </Link>
                        <ChevronRight className="h-4 w-4" />
                        <span className="text-white">Universities</span>
                    </nav>
                    <h1 className="mt-4 text-3xl font-bold tracking-tight text-white sm:text-5xl">Our partner universities</h1>
                    <p className="mt-3 max-w-2xl text-lg text-navy-200">
                        Explore the universities we work with around the world and find the right place for your studies.
                    </p>
                </div>
            </section>

            <section className="bg-surface pb-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="-mt-10 rounded-2xl border border-slate-200 bg-white p-4 shadow-xl sm:p-5">
                        <label className="relative block">
                            <span className="sr-only">Search universities</span>
                            <Search className="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-navy-400" />
                            <input
                                type="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search by university or city…"
                                className="h-12 w-full rounded-xl border border-slate-200 bg-white pr-10 pl-12 text-navy-900 placeholder:text-navy-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 focus:outline-none"
                            />
                            {search && (
                                <button
                                    type="button"
                                    onClick={() => setSearch('')}
                                    className="absolute top-1/2 right-3 -translate-y-1/2 rounded-full p-1 text-navy-400 hover:bg-slate-100 hover:text-navy-700"
                                    aria-label="Clear search"
                                >
                                    <X className="h-4 w-4" />
                                </button>
                            )}
                        </label>
                        {countries.length > 1 && (
                            <div className="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="Filter by country">
                                <Chip active={!filters.country} onClick={() => visit({ country: null })}>
                                    All countries <span className="text-xs opacity-70">{total}</span>
                                </Chip>
                                {countries.map((country) => (
                                    <Chip key={country.id} active={filters.country === country.id} onClick={() => visit({ country: country.id })}>
                                        {flagUrl(country) && <img src={flagUrl(country)} alt="" className="h-3 w-4.5 rounded-[2px] object-cover" />}
                                        {country.name}
                                        <span className="text-xs opacity-70">{country.universities_count}</span>
                                    </Chip>
                                ))}
                            </div>
                        )}
                    </div>

                    <p className="mt-8 mb-5 text-sm text-navy-600">
                        Showing <span className="font-semibold text-navy-900">{universities.total}</span> {universities.total === 1 ? 'university' : 'universities'}
                    </p>

                    {universities.data.length ? (
                        <>
                            <div className="grid grid-cols-1 gap-5 min-[480px]:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                {universities.data.map((university) => (
                                    <UniversityCard key={university.id} university={university} />
                                ))}
                            </div>
                            <div className="mt-8">
                                <Pagination meta={universities} />
                            </div>
                        </>
                    ) : (
                        <EmptyState icon={Landmark} title="No universities found" description="Try a different search or country." />
                    )}
                </div>
            </section>

            <CallToAction />
        </SiteLayout>
    );
}

function UniversityCard({ university }) {
    const flag = flagUrl(university.country);
    const cover = university.cover_image_url || university.country?.cover_image_url;

    return (
        <Link
            href={`/courses?university=${university.id}`}
            className="group relative block aspect-[4/3] overflow-hidden rounded-2xl bg-navy-800 shadow-sm transition hover:shadow-xl"
        >
            {cover ? (
                <img
                    src={cover}
                    alt={university.name}
                    loading="lazy"
                    className="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105"
                />
            ) : (
                <Landmark className="absolute top-1/2 left-1/2 h-14 w-14 -translate-x-1/2 -translate-y-1/2 text-navy-600" />
            )}
            <div className="absolute inset-0 bg-linear-to-t from-navy-950 via-navy-950/60 to-navy-950/0" />

            {university.world_ranking && (
                <span className="absolute top-3 left-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-xs font-bold text-navy-900 shadow">
                    <Trophy className="h-3.5 w-3.5 text-brand-600" /> World #{university.world_ranking}
                </span>
            )}
            {university.logo_url && (
                <img src={university.logo_url} alt="" className="absolute top-3 right-3 h-10 w-10 rounded-lg bg-white object-contain p-1 shadow" />
            )}

            <div className="absolute inset-x-0 bottom-0 flex items-end justify-between gap-3 p-4">
                <div className="min-w-0">
                    <p className="flex items-center gap-1 text-xs font-semibold text-white/90">
                        <MapPin className="h-3.5 w-3.5 shrink-0 text-brand-400" />
                        <span className="truncate">{[university.city, university.country?.name].filter(Boolean).join(', ')}</span>
                    </p>
                    <h3 className="mt-0.5 line-clamp-2 text-lg leading-snug font-bold text-white">{university.name}</h3>
                    <p className="mt-1 flex items-center gap-1 text-xs text-white/80">
                        <BookOpen className="h-3.5 w-3.5" /> {university.courses_count} {university.courses_count === 1 ? 'course' : 'courses'}
                    </p>
                </div>
                {flag && <img src={flag} alt="" loading="lazy" className="h-7 w-10 shrink-0 rounded object-cover shadow ring-2 ring-white/80" />}
            </div>
        </Link>
    );
}

function Chip({ active, onClick, children }) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={cn(
                'inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold whitespace-nowrap transition',
                active ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-navy-700 hover:border-brand-300 hover:text-brand-700',
            )}
        >
            {children}
        </button>
    );
}
