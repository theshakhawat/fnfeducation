import { useState } from 'react';
import { Link, useForm, usePage } from '@inertiajs/react';
import { CalendarCheck2, CheckCircle2, ChevronRight, Clock, GraduationCap, MapPin, MessageCircle, Phone, X } from 'lucide-react';
import Button from '@/Components/Button';
import { InputError, Label, PhoneInput, SelectInput, TextInput } from '@/Components/Form';
import RateLimitNotice from '@/Components/Site/RateLimitNotice';
import SiteLayout from '@/Layouts/SiteLayout';
import { formatTime } from '@/lib/consultations';
import { cn } from '@/lib/utils';

const expectations = [
    'A one-to-one session with an experienced counsellor',
    'Course, university and country options that fit your profile',
    'A clear plan for applications, scholarships and visa',
    'Completely free, with no obligation',
];

/** ISO weekday (1 = Monday … 7 = Sunday) of a "YYYY-MM-DD" string, timezone-safe. */
function isoWeekday(value) {
    const [y, m, d] = value.split('-').map(Number);
    return new Date(y, m - 1, d).getDay() || 7;
}

const dayNames = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

export default function BookConsultation({ countries, levels, educationLevels, languageTests, timeSlots, schedule, selectedCourse }) {
    const { site } = usePage().props;
    const [course, setCourse] = useState(selectedCourse);

    const { data, setData, post, processing, errors, clearErrors } = useForm({
        course_id: selectedCourse?.id ?? '',
        full_name: '',
        phone: '',
        email: '',
        country_id: selectedCourse ? String(selectedCourse.country.id) : '',
        study_level: selectedCourse?.level ?? '',
        last_education: '',
        result: '',
        has_language_test: false,
        language_test: '',
        language_test_name: '',
        language_test_score: '',
        preferred_date: '',
        preferred_time: '',
    });

    const closedDay = data.preferred_date && schedule.closedDays.includes(isoWeekday(data.preferred_date));
    const isSlotPast = (slot) => data.preferred_date === schedule.today && slot <= schedule.now;
    const closedNames = schedule.closedDays.map((d) => dayNames[d]).join(', ');

    const languageTest = languageTests.find((test) => test.value === data.language_test);

    const changeLanguageTest = (changes) => {
        setData((current) => ({ ...current, language_test_name: '', language_test_score: '', ...changes }));
        clearErrors('language_test', 'language_test_name', 'language_test_score');
    };

    const changeDate = (value) => {
        setData((current) => ({
            ...current,
            preferred_date: value,
            // Drop a time that is no longer valid for the new date.
            preferred_time: value === schedule.today && current.preferred_time && current.preferred_time <= schedule.now ? '' : current.preferred_time,
        }));
        clearErrors('preferred_date', 'preferred_time');
    };

    const submit = (e) => {
        e.preventDefault();
        post('/book-consultation', { preserveScroll: true });
    };

    return (
        <SiteLayout
            title="Book a Free Consultation"
            description="Book a free one-to-one study abroad consultation with FNF Education."
            destinations={countries}
        >
            <section className="bg-linear-to-br from-navy-950 via-navy-900 to-navy-700">
                <div className="mx-auto max-w-7xl px-4 pt-10 pb-24 sm:px-6 lg:px-8 lg:pt-14">
                    <nav className="flex items-center gap-1.5 text-sm text-navy-300" aria-label="Breadcrumb">
                        <Link href="/" className="hover:text-white">
                            Home
                        </Link>
                        <ChevronRight className="h-4 w-4" />
                        <span className="text-white">Book a consultation</span>
                    </nav>
                    <h1 className="mt-4 text-3xl font-bold tracking-tight text-white sm:text-4xl">Book a free consultation</h1>
                    <p className="mt-2 max-w-2xl text-navy-200">
                        Tell us a little about yourself and pick a time to visit our office. We&apos;ll confirm your appointment on WhatsApp.
                    </p>
                </div>
            </section>

            <div className="mx-auto -mt-16 grid max-w-7xl gap-6 px-4 pb-16 sm:px-6 lg:grid-cols-3 lg:px-8">
                <form onSubmit={submit} noValidate className="rounded-2xl border border-slate-200 bg-white shadow-xl lg:col-span-2">
                    <FormSection number="1" title="Your details">
                        <TextInput
                            label="Full name"
                            value={data.full_name}
                            onChange={(e) => setData('full_name', e.target.value)}
                            error={errors.full_name}
                            autoComplete="name"
                            required
                            className="sm:col-span-2"
                        />
                        <PhoneInput
                            label="WhatsApp number"
                            icon={MessageCircle}
                            value={data.phone}
                            onChange={(phone) => setData('phone', phone)}
                            error={errors.phone}
                            hint="11-digit Bangladeshi number. We'll confirm your appointment on WhatsApp."
                            required
                        />
                        <TextInput
                            label="Email (optional)"
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            error={errors.email}
                            autoComplete="email"
                        />
                    </FormSection>

                    <FormSection number="2" title="Your study plans">
                        {course && (
                            <div className="flex flex-col gap-3 rounded-xl border border-brand-200 bg-brand-50/60 p-4 sm:col-span-2 sm:flex-row sm:items-center">
                                <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white">
                                    <GraduationCap className="h-5 w-5" />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="text-xs font-semibold tracking-wide text-brand-700 uppercase">Selected course</p>
                                    <p className="font-bold text-navy-900">{course.title}</p>
                                    <p className="text-sm text-navy-600">
                                        {course.university}
                                        {course.city && `, ${course.city}`} · {course.country.name}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => {
                                        setCourse(null);
                                        setData('course_id', '');
                                        clearErrors('course_id');
                                    }}
                                    className="inline-flex items-center gap-1 self-start rounded-lg px-2.5 py-1.5 text-sm font-medium text-navy-600 hover:bg-white hover:text-red-600 sm:self-center"
                                >
                                    <X className="h-4 w-4" /> Remove
                                </button>
                                <InputError message={errors.course_id} className="sm:basis-full" />
                            </div>
                        )}
                        <SelectInput
                            searchable
                            label="Where do you want to study?"
                            value={data.country_id}
                            onChange={(e) => setData('country_id', e.target.value)}
                            options={countries.map((c) => ({ value: String(c.id), label: c.name }))}
                            placeholder="Select a country"
                            error={errors.country_id}
                            disabled={!!course}
                            hint={course ? 'Set by your selected course.' : undefined}
                            required
                        />
                        <SelectInput
                            searchable
                            label="What do you want to study?"
                            value={data.study_level}
                            onChange={(e) => setData('study_level', e.target.value)}
                            options={levels}
                            placeholder="Select a study level"
                            error={errors.study_level}
                            disabled={!!course}
                            hint={course ? 'Set by your selected course.' : undefined}
                            required
                        />
                    </FormSection>

                    <FormSection number="3" title="Academic background">
                        <SelectInput
                            searchable
                            label="Last completed education"
                            value={data.last_education}
                            onChange={(e) => setData('last_education', e.target.value)}
                            options={educationLevels.map((level) => ({ value: level, label: level }))}
                            placeholder="Select your last qualification"
                            error={errors.last_education}
                            required
                        />
                        <TextInput
                            label="Result"
                            value={data.result}
                            onChange={(e) => setData('result', e.target.value)}
                            error={errors.result}
                            placeholder="e.g. GPA 5.00 or CGPA 3.50"
                            maxLength={50}
                            required
                        />
                        <div className="sm:col-span-2">
                            <Label required>Have you taken a language test?</Label>
                            <p className="-mt-1 mb-2 text-xs text-navy-500">For example IELTS, TOEFL, Duolingo or PTE, or an MOI certificate.</p>
                            <div className="grid max-w-xs grid-cols-2 gap-2" role="radiogroup" aria-label="Have you taken a language test?">
                                {[
                                    { value: true, label: 'Yes' },
                                    { value: false, label: 'No' },
                                ].map((option) => (
                                    <button
                                        key={option.label}
                                        type="button"
                                        role="radio"
                                        aria-checked={data.has_language_test === option.value}
                                        onClick={() =>
                                            option.value !== data.has_language_test && changeLanguageTest({ has_language_test: option.value, language_test: '' })
                                        }
                                        className={cn(
                                            'h-11 rounded-xl border text-sm font-semibold transition',
                                            data.has_language_test === option.value
                                                ? 'border-brand-600 bg-brand-600 text-white shadow-sm'
                                                : 'border-slate-200 bg-white text-navy-700 hover:border-brand-300 hover:bg-brand-50',
                                        )}
                                    >
                                        {option.label}
                                    </button>
                                ))}
                            </div>
                            <InputError message={errors.has_language_test} />
                        </div>
                        {data.has_language_test && (
                            <>
                                <SelectInput
                                    searchable
                                    label="Which test?"
                                    value={data.language_test}
                                    onChange={(e) => changeLanguageTest({ language_test: e.target.value })}
                                    options={languageTests}
                                    placeholder="Select your test"
                                    error={errors.language_test}
                                    required
                                />
                                {data.language_test === 'other' && (
                                    <TextInput
                                        label="Name of the test"
                                        value={data.language_test_name}
                                        onChange={(e) => setData('language_test_name', e.target.value)}
                                        error={errors.language_test_name}
                                        maxLength={60}
                                        required
                                    />
                                )}
                                <LanguageTestScore
                                    test={languageTest}
                                    value={data.language_test_score}
                                    onChange={(e) => setData('language_test_score', e.target.value)}
                                    error={errors.language_test_score}
                                />
                            </>
                        )}
                    </FormSection>

                    <FormSection number="4" title="When will you visit our office?">
                        <TextInput
                            label="Date"
                            type="date"
                            value={data.preferred_date}
                            min={schedule.today}
                            max={schedule.maxDate}
                            onChange={(e) => changeDate(e.target.value)}
                            error={errors.preferred_date || (closedDay ? `Our office is closed on ${closedNames}. Please choose another day.` : undefined)}
                            hint={`Open every day except ${closedNames}.`}
                            required
                        />
                        <div className="sm:col-span-2">
                            <Label required>Time</Label>
                            {!data.preferred_date || closedDay ? (
                                <p className="rounded-xl border border-dashed border-slate-300 px-4 py-3 text-sm text-navy-500">
                                    {closedDay ? 'Choose an open day to see available times.' : 'Choose a date first to see available times.'}
                                </p>
                            ) : (
                                <div className="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6" role="radiogroup" aria-label="Time">
                                    {timeSlots.map((slot) => {
                                        const past = isSlotPast(slot);
                                        const selected = data.preferred_time === slot;
                                        return (
                                            <button
                                                key={slot}
                                                type="button"
                                                role="radio"
                                                aria-checked={selected}
                                                disabled={past}
                                                onClick={() => setData('preferred_time', slot)}
                                                className={cn(
                                                    'h-10 rounded-lg border text-sm font-medium transition disabled:cursor-not-allowed disabled:border-slate-100 disabled:bg-slate-50 disabled:text-slate-300',
                                                    selected
                                                        ? 'border-brand-600 bg-brand-600 text-white shadow-sm'
                                                        : 'border-slate-200 bg-white text-navy-700 hover:border-brand-300 hover:bg-brand-50',
                                                )}
                                            >
                                                {formatTime(slot)}
                                            </button>
                                        );
                                    })}
                                </div>
                            )}
                            <InputError message={errors.preferred_time} />
                        </div>
                    </FormSection>

                    <RateLimitNotice message={errors.rate_limit} className="mx-5 mt-5 sm:mx-8" />
                    <div className="flex flex-col gap-3 border-t border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                        <p className="text-xs text-navy-500">By booking you agree to be contacted by FNF Education about your enquiry.</p>
                        <Button type="submit" size="xl" pill loading={processing} disabled={closedDay}>
                            <CalendarCheck2 className="h-5 w-5" /> Book now
                        </Button>
                    </div>
                </form>

                <aside className="space-y-6">
                    <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 className="text-lg font-bold text-navy-900">What to expect</h2>
                        <ul className="mt-4 space-y-3">
                            {expectations.map((item) => (
                                <li key={item} className="flex gap-3 text-sm text-navy-700">
                                    <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-brand-600" />
                                    {item}
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div className="rounded-2xl bg-navy-950 p-6 text-navy-100">
                        <h2 className="text-lg font-bold text-white">Visit our office</h2>
                        <ul className="mt-4 space-y-3 text-sm">
                            <li className="flex gap-3">
                                <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-brand-500" /> {site.address}
                            </li>
                            <li className="flex gap-3">
                                <Clock className="mt-0.5 h-4 w-4 shrink-0 text-brand-500" /> {site.office_hours}
                            </li>
                            <li>
                                <a href={`tel:${site.phone.replace(/\s|-/g, '')}`} className="flex gap-3 hover:text-white">
                                    <Phone className="mt-0.5 h-4 w-4 shrink-0 text-brand-500" /> {site.phone}
                                </a>
                            </li>
                        </ul>
                    </div>
                </aside>
            </div>
        </SiteLayout>
    );
}

function FormSection({ number, title, children }) {
    return (
        <fieldset className="border-b border-slate-100 p-5 last-of-type:border-b-0 sm:p-8">
            <legend className="sr-only">{title}</legend>
            <div className="mb-5 flex items-center gap-3">
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">{number}</span>
                <h2 className="text-lg font-bold text-navy-900">{title}</h2>
            </div>
            <div className="grid gap-5 sm:grid-cols-2">{children}</div>
        </fieldset>
    );
}

/** The student's score: a number, a level from a list, or free text. An MOI certificate has none. */
function LanguageTestScore({ test, ...props }) {
    if (!test || test.value === 'moi') return null;

    if (test.levels.length) {
        return (
            <SelectInput
                searchable
                label="Your level"
                options={test.levels.map((level) => ({ value: level, label: level }))}
                placeholder="Select your level"
                required
                {...props}
            />
        );
    }

    if (test.range) {
        const { min, max, step } = test.range;

        return <TextInput label="Your overall score" type="number" min={min} max={max} step={step} hint={`From ${min} to ${max}.`} required {...props} />;
    }

    return <TextInput label="Your score or level" maxLength={20} required {...props} />;
}
