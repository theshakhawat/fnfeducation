import { Link } from '@inertiajs/react';
import { ChevronRight, Trophy } from 'lucide-react';
import EmptyState from '@/Components/EmptyState';
import Pagination from '@/Components/Pagination';
import CallToAction from '@/Components/Site/CallToAction';
import StoryCard from '@/Components/Site/StoryCard';
import SiteLayout from '@/Layouts/SiteLayout';
import { flagUrl } from '@/lib/site';
import { cn } from '@/lib/utils';

export default function SuccessStories({ stories, countries, filters, destinations }) {
    return (
        <SiteLayout
            title="Success Stories"
            description="Meet Bangladeshi students who are now studying abroad with help from FNF Education."
            destinations={destinations}
        >
            <section className="relative isolate overflow-hidden bg-navy-950">
                <div className="absolute inset-0 -z-10 bg-linear-to-br from-navy-950 via-navy-900 to-brand-900/60" />
                <div className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
                    <nav className="flex items-center gap-1.5 text-sm text-navy-300" aria-label="Breadcrumb">
                        <Link href="/" className="hover:text-white">
                            Home
                        </Link>
                        <ChevronRight className="h-4 w-4" />
                        <span className="text-white">Success stories</span>
                    </nav>
                    <h1 className="mt-4 max-w-3xl text-3xl font-bold tracking-tight text-white sm:text-5xl">Real students. Real journeys abroad.</h1>
                    <p className="mt-4 max-w-2xl text-lg text-navy-200">
                        Meet students from Bangladesh who are now studying at universities around the world — in their own words, photos and videos.
                    </p>
                </div>
            </section>

            <section className="bg-surface py-12 sm:py-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    {countries.length > 1 && (
                        <div className="-mx-4 mb-8 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="Filter by country">
                            <FilterChip href="/success-stories" active={!filters.country}>
                                All stories
                            </FilterChip>
                            {countries.map((country) => (
                                <FilterChip key={country.id} href={`/success-stories?country=${country.id}`} active={filters.country === country.id}>
                                    {flagUrl(country) && <img src={flagUrl(country)} alt="" className="h-3 w-4.5 rounded-[2px] object-cover" />}
                                    {country.name}
                                    <span className="text-xs opacity-70">{country.success_stories_count}</span>
                                </FilterChip>
                            ))}
                        </div>
                    )}

                    {stories.data.length ? (
                        <>
                            <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                {stories.data.map((story) => (
                                    <StoryCard key={story.id} story={story} />
                                ))}
                            </div>
                            <div className="mt-8">
                                <Pagination meta={stories} />
                            </div>
                        </>
                    ) : (
                        <EmptyState icon={Trophy} title="No stories yet" description="Success stories will appear here soon." />
                    )}
                </div>
            </section>

            <CallToAction />
        </SiteLayout>
    );
}

function FilterChip({ href, active, children }) {
    return (
        <Link
            href={href}
            preserveScroll
            className={cn(
                'inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold whitespace-nowrap transition',
                active ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-navy-700 hover:border-brand-300 hover:text-brand-700',
            )}
        >
            {children}
        </Link>
    );
}
