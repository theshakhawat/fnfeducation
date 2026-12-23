import { useEffect, useRef, useState } from 'react';
import { router } from '@inertiajs/react';
import { SearchX, Search, SlidersHorizontal, X } from 'lucide-react';
import Button from '@/Components/Button';
import SearchSelect from '@/Components/SearchSelect';
import EmptyState from '@/Components/EmptyState';
import Pagination from '@/Components/Pagination';
import CourseCard from '@/Components/Site/CourseCard';
import SiteLayout from '@/Layouts/SiteLayout';
import { cleanQuery } from '@/lib/site';

const emptyFilters = { search: '', country: '', level: '', university: '' };

export default function CoursesIndex({ courses, filters, countries, universities, levels }) {
    const [values, setValues] = useState({ ...emptyFilters, ...filters });
    const firstRender = useRef(true);

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return undefined;
        }
        const timer = setTimeout(() => {
            router.get('/courses', cleanQuery(values), { preserveState: true, preserveScroll: true, replace: true });
        }, 350);
        return () => clearTimeout(timer);
    }, [values]);

    const set = (name, value) => setValues((current) => ({ ...current, [name]: value }));
    const hasFilters = Object.values(values).some(Boolean);

    const selectClass =
        'h-11 w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 focus:outline-none';

    return (
        <SiteLayout
            title="Find a Course"
            description="Search courses at top universities around the world by subject, destination and study level."
            destinations={countries}
        >
            <section className="bg-linear-to-br from-navy-950 via-navy-900 to-navy-700">
                <div className="mx-auto max-w-7xl px-4 pt-10 pb-20 sm:px-6 lg:px-8 lg:pt-14">
                    <h1 className="text-3xl font-bold tracking-tight text-white sm:text-4xl">Find your course</h1>
                    <p className="mt-2 text-navy-200">Compare courses at top universities worldwide by subject, destination and level.</p>
                </div>
            </section>

            <div className="mx-auto -mt-12 max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
                <div className="rounded-2xl border border-slate-200 bg-white p-3 shadow-xl sm:p-4">
                    <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr]">
                        <div className="relative md:col-span-2 lg:col-span-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3.5 h-5 w-5 -translate-y-1/2 text-slate-400" />
                            <input
                                type="search"
                                value={values.search}
                                onChange={(e) => set('search', e.target.value)}
                                placeholder="Course or university name"
                                aria-label="Search courses"
                                className="h-11 w-full rounded-xl border border-slate-200 bg-white pr-3 pl-11 text-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 focus:outline-none"
                            />
                        </div>
                        <SearchSelect
                            value={values.country}
                            onChange={(e) => set('country', e.target.value)}
                            options={countries.map((country) => ({ value: String(country.id), label: country.name }))}
                            placeholder="All destinations"
                            searchPlaceholder="Search destinations…"
                            clearable
                            aria-label="Destination"
                            className={selectClass}
                        />
                        <SearchSelect
                            value={values.level}
                            onChange={(e) => set('level', e.target.value)}
                            options={levels}
                            placeholder="All study levels"
                            searchPlaceholder="Search study levels…"
                            clearable
                            aria-label="Study level"
                            className={selectClass}
                        />
                        <SearchSelect
                            value={values.university}
                            onChange={(e) => set('university', e.target.value)}
                            options={universities.map((university) => ({ value: String(university.id), label: university.name }))}
                            placeholder="All universities"
                            searchPlaceholder="Search universities…"
                            clearable
                            aria-label="University"
                            className={selectClass}
                        />
                    </div>
                </div>

                <div className="mt-8 flex flex-wrap items-center justify-between gap-3">
                    <p className="flex items-center gap-2 text-sm text-slate-600">
                        <SlidersHorizontal className="h-4 w-4 text-brand-600" />
                        <span>
                            <span className="font-semibold text-slate-900">{courses.total}</span> {courses.total === 1 ? 'course' : 'courses'} found
                        </span>
                    </p>
                    {hasFilters && (
                        <button
                            type="button"
                            onClick={() => setValues(emptyFilters)}
                            className="inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-brand-700"
                        >
                            <X className="h-4 w-4" /> Clear filters
                        </button>
                    )}
                </div>

                {courses.data.length ? (
                    <div className="mt-5 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        {courses.data.map((course) => (
                            <CourseCard key={course.id} course={course} />
                        ))}
                    </div>
                ) : (
                    <div className="mt-5 rounded-2xl border border-dashed border-slate-300 bg-white">
                        <EmptyState
                            icon={SearchX}
                            title="No courses match your search"
                            description="Try a different keyword or remove some filters."
                            action={
                                hasFilters && (
                                    <Button variant="secondary" size="sm" onClick={() => setValues(emptyFilters)}>
                                        Clear filters
                                    </Button>
                                )
                            }
                        />
                    </div>
                )}

                {courses.last_page > 1 && (
                    <div className="mt-8 rounded-2xl border border-slate-200 bg-white">
                        <Pagination meta={courses} />
                    </div>
                )}
            </div>
        </SiteLayout>
    );
}
