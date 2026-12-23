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
                <Fact icon={Languages} label="IELTS" value={course.ielts_score ? `${course.ielts_score}+` : null} />
                <Fact
                    icon={CalendarDays}
                    label="Intakes"
                    value={sortMonths(course.intakes)
                        .map((m) => m.slice(0, 3))
                        .join(', ')}
                    className="col-span-2"
                />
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
