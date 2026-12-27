import { CalendarDays, Clock, GraduationCap, Languages, MapPin } from 'lucide-react';
import Badge from '@/Components/Badge';
import Button from '@/Components/Button';
import { formatMoney, sortMonths } from '@/lib/utils';
import { flagUrl } from '@/lib/site';

const levelLabels = { foundation: 'Foundation', diploma: 'Diploma', bachelor: "Bachelor's", master: "Master's", phd: 'PhD' };

export default function CourseCard({ course }) {
    const country = course.university?.country;
    const flag = flagUrl(country);

    return (
        <article className="group flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-lg sm:p-6">
            <div className="flex items-start justify-between gap-3">
                <Badge tone="green">{levelLabels[course.level] ?? course.level}</Badge>
                {country && (
                    <span className="inline-flex items-center gap-1.5 text-xs font-medium text-navy-500">
                        {flag && <img src={flag} alt="" className="h-3.5 w-5 rounded-[2px] object-cover ring-1 ring-slate-200" loading="lazy" />}
                        {country.name}
                    </span>
                )}
            </div>

            <h3 className="mt-4 text-lg leading-snug font-semibold text-navy-900 group-hover:text-brand-700">{course.title}</h3>
            <p className="mt-1 flex items-center gap-1.5 text-sm text-navy-500">
                <GraduationCap className="h-4 w-4 shrink-0 text-brand-600" />
                <span className="truncate">{course.university?.name}</span>
            </p>
            {course.university?.city && (
                <p className="mt-1 flex items-center gap-1.5 text-sm text-navy-500">
                    <MapPin className="h-4 w-4 shrink-0 text-brand-600" />
                    <span className="truncate">{course.university.city}</span>
                </p>
            )}

            <dl className="mt-5 grid grid-cols-2 gap-3 rounded-xl bg-navy-50/70 p-3 text-sm">
                <Fact icon={Clock} label="Duration" value={course.duration} />
                <Fact
                    icon={CalendarDays}
                    label="Intakes"
                    value={sortMonths(course.intakes)
                        .map((m) => m.slice(0, 3))
                        .join(', ')}
                />
                <LanguageTests requirements={course.language_requirements} />
            </dl>

            <div className="mt-auto flex items-end justify-between gap-3 pt-5">
                <div className="min-w-0">
                    <p className="text-xs text-navy-500">Tuition / year</p>
                    <p className="truncate text-lg font-bold text-navy-900">{formatMoney(course.tuition_fee, course.currency)}</p>
                </div>
                <Button href={`/book-consultation?course=${course.id}`} size="sm" pill>
                    Book now
                </Button>
            </div>
        </article>
    );
}

/** Every accepted test; a student needs only one of them. */
function LanguageTests({ requirements = [] }) {
    return (
        <div className="col-span-2 min-w-0">
            <dt className="flex items-center gap-1 text-xs text-navy-500">
                <Languages className="h-3.5 w-3.5" /> Language test{requirements.length > 1 && ' (any one)'}
            </dt>
            <dd className="mt-0.5 font-medium break-words text-navy-800">
                {requirements.length ? (
                    <ul className="flex flex-wrap gap-1.5 pt-0.5">
                        {requirements.map((requirement) => (
                            <li key={requirement} className="rounded-md bg-white px-2 py-0.5 text-xs ring-1 ring-navy-100">
                                {requirement}
                            </li>
                        ))}
                    </ul>
                ) : (
                    '—'
                )}
            </dd>
        </div>
    );
}

function Fact({ icon: Icon, label, value, className = '' }) {
    return (
        <div className={`min-w-0 ${className}`}>
            <dt className="flex items-center gap-1 text-xs text-navy-500">
                <Icon className="h-3.5 w-3.5" /> {label}
            </dt>
            <dd className="mt-0.5 truncate font-medium text-navy-800">{value || '—'}</dd>
        </div>
    );
}
