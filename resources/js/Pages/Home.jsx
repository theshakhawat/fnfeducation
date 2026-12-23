import { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { ArrowRight, BookOpenCheck, CheckCircle2, Globe2, GraduationCap, Landmark, Search, Trophy } from 'lucide-react';
import Button from '@/Components/Button';
import SearchSelect from '@/Components/SearchSelect';
import CallToAction from '@/Components/Site/CallToAction';
import CourseCard from '@/Components/Site/CourseCard';
import StoryCard from '@/Components/Site/StoryCard';
import JourneySteps from '@/Components/Site/JourneySteps';
import SiteLayout from '@/Layouts/SiteLayout';
import { ServiceIcon } from '@/lib/serviceIcons';
import { cleanQuery, flagUrl } from '@/lib/site';
import { initials, isExternalUrl } from '@/lib/utils';

export default function Home({ hero, sections, whyUs, stats, destinations, universities, courses, services, stories, footerDestinations, searchOptions }) {
    return (
        <SiteLayout
            title="Study Abroad from Bangladesh"
            description="FNF Education helps Bangladeshi students study abroad: free counselling, course and university selection, applications and visa support."
            destinations={footerDestinations}
        >
            <Hero hero={hero} stats={stats} searchOptions={searchOptions} />
            {sections.stats.enabled && <StatsStrip stats={stats} />}

            {sections.destinations.enabled && destinations.length > 0 && (
                <Section id="destinations" {...sectionText(sections.destinations)}>
                    <div className="grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 lg:grid-cols-4">
                        {destinations.map((country) => (
                            <DestinationCard key={country.id} country={country} />
                        ))}
                    </div>
                </Section>
            )}

            {sections.services.enabled && services.length > 0 && (
                <Section
                    id="services"
                    {...sectionText(sections.services)}
                    action={<SeeAll href="/services" label="View all services" />}
                    className="bg-surface"
                >
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {services.map((service) => (
                            <Link
                                key={service.id}
                                href={`/services#${service.slug}`}
                                className="group rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md"
                            >
                                <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm">
                                    <ServiceIcon name={service.icon} className="h-6 w-6" />
                                </span>
                                <h3 className="mt-5 text-lg font-semibold text-navy-900 group-hover:text-brand-700">{service.title}</h3>
                                <p className="mt-2 text-sm leading-relaxed text-navy-600">{service.short_description}</p>
                            </Link>
                        ))}
                    </div>
                </Section>
            )}

            {sections.universities.enabled && universities.length > 0 && (
                <Section id="universities" {...sectionText(sections.universities)} action={<SeeAll href="/universities" label="View all universities" />}>
                    <div className="grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 lg:grid-cols-4">
                        {universities.map((university) => (
                            <UniversityCard key={university.id} university={university} />
                        ))}
                    </div>
                </Section>
            )}

            {sections.courses.enabled && courses.length > 0 && (
                <Section {...sectionText(sections.courses)} action={<SeeAll href="/courses" label="View all courses" />} className="bg-surface">
                    <div className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        {courses.map((course) => (
                            <CourseCard key={course.id} course={course} />
                        ))}
                    </div>
                </Section>
            )}

            {sections.stories.enabled && stories.length > 0 && (
                <Section {...sectionText(sections.stories)} action={<SeeAll href="/success-stories" label="See all stories" />}>
                    <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {stories.map((story) => (
                            <StoryCard key={story.id} story={story} />
                        ))}
                    </div>
                </Section>
            )}

            {sections.journey.enabled && <JourneySteps className="bg-surface" />}

            {whyUs && <WhyUs block={whyUs} stats={stats} />}
            {sections.cta.enabled && <CallToAction />}
        </SiteLayout>
    );
}

/** Heading texts an admin set for a homepage section (Admin → Homepage Sections). */
function sectionText(section) {
    return { eyebrow: section.eyebrow, title: section.title, text: section.text };
}

function Hero({ hero, stats, searchOptions }) {
    const { site } = usePage().props;
    const [values, setValues] = useState({ search: '', country: '', level: '' });
    const set = (name, value) => setValues((current) => ({ ...current, [name]: value }));

    const submit = (e) => {
        e.preventDefault();
        router.get('/courses', cleanQuery(values));
    };

    const popular = hero.hero_popular_enabled ? hero.hero_popular : [];
    const badge = (hero.hero_badge ?? '')
        .replaceAll('{universities}', stats.universities)
        .replaceAll('{countries}', stats.countries)
        .replaceAll('{courses}', stats.courses);
    const field =
        'h-12 w-full min-w-0 rounded-xl border border-navy-100 bg-navy-50/60 px-3 text-sm text-navy-800 focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/25 focus:outline-none';

    return (
        <section className="relative isolate overflow-hidden bg-navy-950">
            <img src={hero.hero_image_url || site.assets.graduates} alt="" className="absolute inset-0 -z-10 h-full w-full object-cover" />
            <div className="absolute inset-0 -z-10 bg-linear-to-r from-navy-950/95 via-navy-950/80 to-navy-950/30" />

            <div className="mx-auto max-w-7xl px-4 pt-14 pb-28 sm:px-6 sm:pt-20 lg:px-8 lg:pt-24 lg:pb-36">
                <div className="max-w-2xl">
                    {hero.hero_badge_enabled && badge && (
                        <span className="mb-5 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white ring-1 ring-white/20 backdrop-blur">
                            <Globe2 className="h-3.5 w-3.5 text-brand-400" /> {badge}
                        </span>
                    )}
                    <h1 className="text-4xl leading-[1.08] font-bold tracking-tight text-white sm:text-5xl lg:text-6xl">
                        {hero.hero_title}
                        {hero.hero_highlight && <span className="text-brand-500"> {hero.hero_highlight}</span>}
                    </h1>
                    {hero.hero_subtitle && <p className="mt-5 max-w-xl text-base text-navy-100 sm:text-lg">{hero.hero_subtitle}</p>}
                </div>

                {hero.hero_search_enabled && (
                    <form onSubmit={submit} className="mt-9 w-full rounded-2xl bg-white p-4 shadow-2xl shadow-navy-950/40 sm:p-5">
                        {hero.hero_search_title && <p className="mb-3 text-sm font-bold text-navy-900">{hero.hero_search_title}</p>}
                        <div className="grid gap-3 md:grid-cols-[2fr_1fr_1fr_auto]">
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-3.5 h-5 w-5 -translate-y-1/2 text-navy-400" />
                                <input
                                    type="search"
                                    value={values.search}
                                    onChange={(e) => set('search', e.target.value)}
                                    placeholder={hero.hero_search_placeholder || 'Course or university'}
                                    aria-label="Search courses"
                                    className={`${field} pl-11 placeholder:text-navy-400`}
                                />
                            </div>
                            <SearchSelect
                                value={values.country}
                                onChange={(e) => set('country', e.target.value)}
                                options={searchOptions.countries.map((country) => ({ value: String(country.id), label: country.name }))}
                                placeholder="Any destination"
                                searchPlaceholder="Search destinations…"
                                clearable
                                aria-label="Destination"
                                className={`${field} text-navy-800`}
                            />
                            <SearchSelect
                                value={values.level}
                                onChange={(e) => set('level', e.target.value)}
                                options={searchOptions.levels}
                                placeholder="Any study level"
                                searchPlaceholder="Search study levels…"
                                clearable
                                aria-label="Study level"
                                className={field}
                            />
                            <Button type="submit" size="xl" pill>
                                <Search className="h-4 w-4" /> Search
                            </Button>
                        </div>
                        {popular.length > 0 && (
                            <div className="mt-4 flex flex-wrap items-center gap-2 text-sm">
                                <span className="text-navy-500">Popular:</span>
                                {popular.map((term) => (
                                    <Link
                                        key={term}
                                        href={`/courses?search=${encodeURIComponent(term)}`}
                                        className="rounded-full border border-navy-100 px-3 py-1 text-navy-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700"
                                    >
                                        {term}
                                    </Link>
                                ))}
                            </div>
                        )}
                    </form>
                )}
            </div>
        </section>
    );
}

function StatsStrip({ stats }) {
    const items = [
        { icon: Globe2, value: stats.countries, label: 'Study destinations' },
        { icon: Landmark, value: stats.universities, label: 'Partner universities' },
        { icon: BookOpenCheck, value: stats.courses, label: 'Courses available' },
        { icon: Trophy, value: stats.stories, label: 'Success stories' },
    ];

    return (
        <div className="relative z-10 mx-auto -mt-14 max-w-6xl px-4 sm:px-6 lg:px-8">
            <div className="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 shadow-xl lg:grid-cols-4">
                {items.map((item) => (
                    <div key={item.label} className="flex flex-col items-center gap-1 bg-white px-3 py-5 text-center sm:flex-row sm:gap-4 sm:px-6 sm:text-left">
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                            <item.icon className="h-5 w-5" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-2xl font-bold text-navy-900 tabular-nums">{Number(item.value).toLocaleString()}</p>
                            <p className="text-xs font-medium text-navy-500 sm:text-sm">{item.label}</p>
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}

function Section({ id, eyebrow, title, text, action, centered = false, className = '', children }) {
    return (
        <section id={id} className={`scroll-mt-24 py-16 sm:py-20 ${className}`}>
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className={`mb-10 flex flex-col gap-4 ${centered ? 'items-center text-center' : 'sm:flex-row sm:items-end sm:justify-between'}`}>
                    <div className={centered ? 'max-w-2xl' : 'max-w-2xl'}>
                        {eyebrow && <p className="text-sm font-semibold tracking-wide text-brand-600 uppercase">{eyebrow}</p>}
                        <h2 className="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">{title}</h2>
                        {text && <p className="mt-3 text-navy-600">{text}</p>}
                    </div>
                    {action}
                </div>
                {children}
            </div>
        </section>
    );
}

function SeeAll({ href, label }) {
    return (
        <Link href={href} className="inline-flex shrink-0 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800">
            {label} <ArrowRight className="h-4 w-4" />
        </Link>
    );
}

function DestinationCard({ country }) {
    const { site } = usePage().props;
    const flag = flagUrl(country);

    return (
        <Link href={`/courses?country=${country.id}`} className="group relative block aspect-[4/3] overflow-hidden rounded-2xl bg-slate-200 shadow-sm">
            <img
                src={country.cover_image_url || site.assets.students}
                alt={`Study in ${country.name}`}
                loading="lazy"
                className="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105"
            />
            <div className="absolute inset-0 bg-linear-to-t from-navy-950/90 via-navy-950/25 to-transparent" />
            <div className="absolute inset-x-0 bottom-0 flex items-end justify-between gap-3 p-4">
                <div className="min-w-0">
                    <p className="text-xs font-semibold text-brand-400">Study in</p>
                    <h3 className="truncate text-xl font-bold text-white">{country.name}</h3>
                    <p className="mt-0.5 text-xs text-white/80">
                        {country.universities_count} {country.universities_count === 1 ? 'university' : 'universities'}
                    </p>
                </div>
                {flag && <img src={flag} alt="" loading="lazy" className="h-7 w-10 shrink-0 rounded object-cover shadow ring-2 ring-white/80" />}
            </div>
        </Link>
    );
}

function UniversityCard({ university }) {
    const flag = flagUrl(university.country);

    return (
        <Link
            href={`/courses?university=${university.id}`}
            className="group flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-lg"
        >
            <div className="flex items-start justify-between gap-3">
                <span className="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-brand-50 text-base font-bold text-brand-700 ring-1 ring-brand-100">
                    {university.logo_url ? <img src={university.logo_url} alt="" className="h-full w-full object-contain" /> : initials(university.name)}
                </span>
                {university.world_ranking && (
                    <span className="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">
                        <Trophy className="h-3.5 w-3.5" /> #{university.world_ranking}
                    </span>
                )}
            </div>
            <h3 className="mt-4 leading-snug font-semibold text-navy-900 group-hover:text-brand-700">{university.name}</h3>
            <p className="mt-auto flex items-center gap-1.5 pt-3 text-sm text-navy-500">
                {flag && <img src={flag} alt="" loading="lazy" className="h-3.5 w-5 rounded-[2px] object-cover ring-1 ring-slate-200" />}
                <span className="truncate">{[university.city, university.country?.name].filter(Boolean).join(', ')}</span>
            </p>
        </Link>
    );
}

function WhyUs({ block, stats }) {
    return (
        <section className="bg-surface py-16 sm:py-20">
            <div className="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
                {block.image_url && (
                    <div className="relative">
                        <img src={block.image_url} alt="" loading="lazy" className="aspect-[5/4] w-full rounded-3xl object-cover shadow-xl" />
                        {block.show_badge && (
                            <div className="absolute right-4 -bottom-6 left-4 mx-auto flex max-w-xs items-center gap-3 rounded-2xl bg-white p-4 shadow-xl sm:right-auto sm:-left-4 sm:mx-0">
                                <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white">
                                    <GraduationCap className="h-5 w-5" />
                                </span>
                                <p className="text-sm text-navy-600">
                                    <span className="font-bold text-navy-900">{stats.courses}+ courses</span> across {stats.countries} countries
                                </p>
                            </div>
                        )}
                    </div>
                )}
                <div className={block.image_url ? 'pt-6 lg:pt-0' : 'lg:col-span-2 lg:max-w-3xl'}>
                    {block.eyebrow && <p className="text-sm font-semibold tracking-wide text-brand-600 uppercase">{block.eyebrow}</p>}
                    <h2 className="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">{block.title}</h2>
                    {block.text && <p className="mt-4 text-navy-600">{block.text}</p>}
                    {block.points.length > 0 && (
                        <ul className="mt-6 space-y-3">
                            {block.points.map((point, index) => (
                                <li key={index} className="flex gap-3 text-navy-700">
                                    <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-brand-600" />
                                    {point}
                                </li>
                            ))}
                        </ul>
                    )}
                    {block.button_label && block.button_url && (
                        <Button href={block.button_url} external={isExternalUrl(block.button_url)} size="lg" pill className="mt-8">
                            {block.button_label} <ArrowRight className="h-4 w-4" />
                        </Button>
                    )}
                </div>
            </div>
        </section>
    );
}
