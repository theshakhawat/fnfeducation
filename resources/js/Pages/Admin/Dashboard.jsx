import { useState } from 'react';
import { Link, router, usePoll } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowDownRight,
    ArrowRight,
    ArrowUpRight,
    BarChart3,
    BookOpen,
    CalendarCheck2,
    CalendarClock,
    Check,
    CheckCheck,
    Globe2,
    Hourglass,
    Landmark,
    Mail,
    MessageCircle,
    Table2,
    Trophy,
    X,
} from 'lucide-react';
import Badge from '@/Components/Badge';
import Card, { CardHeader } from '@/Components/Card';
import EmptyState from '@/Components/EmptyState';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';
import { consultationStatusTone, formatTime, whatsappUrl } from '@/lib/consultations';
import { cn, formatDate, initials } from '@/lib/utils';

const statusBar = {
    pending: 'bg-amber-400',
    confirmed: 'bg-sky-500',
    completed: 'bg-brand-500',
    cancelled: 'bg-slate-400',
};

/** Quick actions offered for a booking in each status. */
const nextActions = {
    pending: [
        { status: 'confirmed', label: 'Confirm', icon: Check, className: 'bg-sky-600 text-white hover:bg-sky-700' },
        { status: 'cancelled', label: 'Cancel', icon: X, className: 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-red-50 hover:text-red-700' },
    ],
    confirmed: [
        { status: 'completed', label: 'Visited', icon: CheckCheck, className: 'bg-brand-600 text-white hover:bg-brand-700' },
        { status: 'cancelled', label: 'Cancel', icon: X, className: 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-red-50 hover:text-red-700' },
    ],
};

export default function Dashboard({
    range,
    ranges,
    period,
    kpis,
    trend,
    byStatus,
    byLevel,
    topDestinations,
    todayVisits,
    awaitingConfirmation,
    missedPending,
    latestMessages,
    content,
    statuses,
}) {
    const [changing, setChanging] = useState(null);
    const statusLabel = Object.fromEntries(statuses.map((s) => [s.value, s.label]));
    const rangeLabel = ranges.find((r) => r.value === range)?.label ?? '';

    // Keep the numbers fresh while the dashboard is open.
    usePoll(60000);

    const chooseRange = (value) => router.get('/admin', value === '30d' ? {} : { range: value }, { preserveScroll: true, preserveState: true, replace: true });

    const changeStatus = (booking, status) =>
        router.patch(
            `/admin/consultations/${booking.id}/status`,
            { status },
            {
                preserveScroll: true,
                onStart: () => setChanging(`${booking.id}-${status}`),
                onFinish: () => setChanging(null),
            },
        );

    return (
        <AdminLayout title="Dashboard">
            <PageHeader
                title="Dashboard"
                description={`Bookings and messages from ${formatDate(period.from)} to today.`}
                actions={
                    <div className="flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-slate-200" role="radiogroup" aria-label="Period">
                        {ranges.map((item) => (
                            <button
                                key={item.value}
                                type="button"
                                role="radio"
                                aria-checked={range === item.value}
                                onClick={() => chooseRange(item.value)}
                                className={cn(
                                    'rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition',
                                    range === item.value ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100',
                                )}
                            >
                                {item.label}
                            </button>
                        ))}
                    </div>
                }
            />

            {missedPending > 0 && (
                <Link
                    href="/admin/consultations?status=pending&when=past"
                    className="mb-6 flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 hover:bg-amber-100"
                >
                    <AlertTriangle className="h-5 w-5 shrink-0 text-amber-600" />
                    <span className="flex-1">
                        <strong>{missedPending}</strong> pending {missedPending === 1 ? 'booking is' : 'bookings are'} past the visit date and still not
                        confirmed or closed.
                    </span>
                    <span className="hidden font-semibold whitespace-nowrap sm:inline">Review →</span>
                </Link>
            )}

            {/* Key numbers */}
            <div className="grid grid-cols-1 gap-4 min-[420px]:grid-cols-2 xl:grid-cols-5">
                <Kpi
                    label={`Bookings · ${rangeLabel}`}
                    value={kpis.bookings}
                    icon={CalendarCheck2}
                    href="/admin/consultations"
                    tone="brand"
                    footer={<Change percent={kpis.bookings_change} previous={kpis.previous_bookings} />}
                />
                <Kpi
                    label="Visits today"
                    value={kpis.today}
                    icon={CalendarClock}
                    href="/admin/consultations?when=today"
                    tone="sky"
                    footer={<span>Pending or confirmed</span>}
                />
                <Kpi
                    label="Awaiting confirmation"
                    value={kpis.pending}
                    icon={Hourglass}
                    href="/admin/consultations?status=pending"
                    tone="amber"
                    footer={<span>All pending bookings</span>}
                />
                <Kpi
                    label="Unread messages"
                    value={kpis.unread_messages}
                    icon={Mail}
                    href="/admin/messages?status=unread"
                    tone="violet"
                    footer={
                        <span>
                            {kpis.messages} received · {rangeLabel}
                        </span>
                    }
                />
                <Kpi
                    label={`Visits completed · ${rangeLabel}`}
                    value={kpis.completed}
                    icon={CheckCheck}
                    href="/admin/consultations?status=completed"
                    tone="rose"
                    footer={<span>{kpis.completion_rate === null ? 'No bookings yet' : `${kpis.completion_rate}% of bookings not cancelled`}</span>}
                />
            </div>

            {/* Trend + status */}
            <div className="mt-6 grid gap-6 lg:grid-cols-3">
                <TrendCard trend={trend} rangeLabel={rangeLabel} total={kpis.bookings} />

                <Card>
                    <CardHeader title="Bookings by status" description={rangeLabel} />
                    <BarList
                        items={byStatus.map((s) => ({ ...s, href: `/admin/consultations?status=${s.value}`, barClass: statusBar[s.value] }))}
                        empty="No bookings in this period"
                    />
                </Card>
            </div>

            {/* Today + awaiting confirmation */}
            <div className="mt-6 grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader
                        title="Today’s office visits"
                        description={new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' })}
                        action={<ViewAll href="/admin/consultations?when=today" />}
                    />
                    {todayVisits.length ? (
                        <ul className="divide-y divide-slate-100">
                            {todayVisits.map((visit) => (
                                <BookingRow
                                    key={visit.id}
                                    booking={visit}
                                    meta={[formatTime(visit.preferred_time), visit.course?.title ?? visit.country?.name].filter(Boolean).join(' · ')}
                                    statusLabel={statusLabel}
                                    changing={changing}
                                    onChange={changeStatus}
                                />
                            ))}
                        </ul>
                    ) : (
                        <EmptyState icon={CalendarClock} title="No visits today" description="Office visits booked for today will show here." />
                    )}
                </Card>

                <Card>
                    <CardHeader
                        title="Waiting for confirmation"
                        description="Upcoming visits — confirm them on WhatsApp, then here."
                        action={<ViewAll href="/admin/consultations?status=pending&when=upcoming" />}
                    />
                    {awaitingConfirmation.length ? (
                        <ul className="divide-y divide-slate-100">
                            {awaitingConfirmation.map((booking) => (
                                <BookingRow
                                    key={booking.id}
                                    booking={booking}
                                    meta={`${formatDate(booking.preferred_date)} · ${formatTime(booking.preferred_time)}`}
                                    statusLabel={statusLabel}
                                    changing={changing}
                                    onChange={changeStatus}
                                />
                            ))}
                        </ul>
                    ) : (
                        <EmptyState icon={CheckCheck} title="All caught up" description="Every upcoming booking has been confirmed." />
                    )}
                </Card>
            </div>

            {/* Destinations, levels, messages */}
            <div className="mt-6 grid gap-6 lg:grid-cols-3">
                <Card>
                    <CardHeader title="Top destinations" description={`Most requested · ${rangeLabel}`} />
                    <BarList
                        items={topDestinations.map((d) => ({ value: d.id, label: d.name, total: d.total, href: `/admin/countries/${d.id}/edit` }))}
                        empty="No bookings in this period"
                        hideZero
                    />
                </Card>

                <Card>
                    <CardHeader title="Study levels" description={`Requested · ${rangeLabel}`} />
                    <BarList items={byLevel} empty="No bookings in this period" hideZero />
                </Card>

                <Card>
                    <CardHeader title="Latest messages" action={<ViewAll href="/admin/messages" />} />
                    {latestMessages.length ? (
                        <ul className="divide-y divide-slate-100">
                            {latestMessages.map((message) => (
                                <li key={message.id}>
                                    <Link href={`/admin/messages/${message.id}`} className="flex items-start gap-3 px-4 py-3 hover:bg-brand-50/40 sm:px-6">
                                        <span
                                            className={cn(
                                                'mt-1.5 h-2 w-2 shrink-0 rounded-full',
                                                message.read_at ? 'bg-transparent ring-1 ring-slate-300' : 'bg-brand-600',
                                            )}
                                            aria-label={message.read_at ? 'Read' : 'Unread'}
                                        />
                                        <span className="min-w-0 flex-1">
                                            <span className={cn('block truncate text-sm', message.read_at ? 'text-slate-700' : 'font-semibold text-slate-900')}>
                                                {message.subject}
                                            </span>
                                            <span className="block truncate text-xs text-slate-500">
                                                {message.name} · {formatDate(message.created_at)}
                                            </span>
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <EmptyState icon={Mail} title="No messages yet" description="Messages from the Contact Us page will show here." />
                    )}
                </Card>
            </div>

            {/* Website content */}
            <h2 className="mt-8 mb-3 text-sm font-semibold tracking-wide text-slate-500 uppercase">Website content</h2>
            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <ContentCard label="Countries" icon={Globe2} href="/admin/countries" counts={content.countries} />
                <ContentCard label="Universities" icon={Landmark} href="/admin/universities" counts={content.universities} />
                <ContentCard label="Courses" icon={BookOpen} href="/admin/courses" counts={content.courses} />
                <ContentCard label="Success stories" icon={Trophy} href="/admin/success-stories" counts={content.stories} />
            </div>
        </AdminLayout>
    );
}

const kpiTones = {
    brand: 'bg-brand-50 text-brand-600',
    sky: 'bg-sky-50 text-sky-600',
    amber: 'bg-amber-50 text-amber-600',
    violet: 'bg-violet-50 text-violet-600',
    rose: 'bg-rose-50 text-rose-600',
};

function Kpi({ label, value, icon: Icon, href, tone, footer }) {
    return (
        <Link
            href={href}
            className="flex flex-col justify-between gap-3 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-brand-300 hover:shadow-md sm:p-5"
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-sm font-medium text-slate-500">{label}</p>
                    <p className="mt-1 text-3xl font-bold tracking-tight text-slate-900 tabular-nums">{Number(value).toLocaleString()}</p>
                </div>
                <span className={cn('flex h-10 w-10 shrink-0 items-center justify-center rounded-xl', kpiTones[tone])}>
                    <Icon className="h-5 w-5" />
                </span>
            </div>
            <div className="text-xs text-slate-500">{footer}</div>
        </Link>
    );
}

/** Change against the previous period, with an arrow and a word so it never relies on colour. */
function Change({ percent, previous }) {
    if (percent === null) {
        return <span>No bookings in the previous period</span>;
    }
    if (percent === 0) {
        return <span>Same as the previous period ({previous})</span>;
    }

    const up = percent > 0;
    const Icon = up ? ArrowUpRight : ArrowDownRight;

    return (
        <span className="inline-flex flex-wrap items-center gap-1">
            <span className={cn('inline-flex items-center gap-0.5 font-semibold', up ? 'text-brand-700' : 'text-red-600')}>
                <Icon className="h-3.5 w-3.5" />
                {up ? 'Up' : 'Down'} {Math.abs(percent)}%
            </span>
            <span>vs previous period ({previous})</span>
        </span>
    );
}

/** A clean round maximum for the y-axis, e.g. 7 → 8, 23 → 25. */
function niceMax(value) {
    if (value <= 4) return 4;
    const magnitude = 10 ** Math.floor(Math.log10(value));
    const step = [1, 2, 2.5, 5, 10].map((s) => s * magnitude).find((s) => s * 4 >= value);
    return step * 4;
}

function TrendCard({ trend, rangeLabel, total }) {
    const [asTable, setAsTable] = useState(false);
    const [active, setActive] = useState(null);
    const max = niceMax(Math.max(...trend.map((point) => point.total), 0));
    const ticks = [max, max / 2, 0];
    const labelEvery = Math.ceil(trend.length / 8);

    return (
        <Card className="lg:col-span-2">
            <CardHeader
                title="Bookings received"
                description={`${total} in the last ${rangeLabel}`}
                action={
                    <button
                        type="button"
                        onClick={() => setAsTable((value) => !value)}
                        className="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium text-slate-500 ring-1 ring-slate-200 hover:bg-slate-50"
                    >
                        {asTable ? <BarChart3 className="h-3.5 w-3.5" /> : <Table2 className="h-3.5 w-3.5" />}
                        {asTable ? 'Chart' : 'Table'}
                    </button>
                }
            />

            {asTable ? (
                <div className="max-h-72 overflow-y-auto">
                    <table className="w-full text-sm">
                        <thead className="sticky top-0 bg-slate-50 text-left text-xs text-slate-500 uppercase">
                            <tr>
                                <th className="px-4 py-2 font-medium sm:px-6">Period</th>
                                <th className="px-4 py-2 text-right font-medium sm:px-6">Bookings</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {trend.map((point) => (
                                <tr key={point.key}>
                                    <td className="px-4 py-2 text-slate-700 sm:px-6">{point.tooltip}</td>
                                    <td className="px-4 py-2 text-right font-semibold text-slate-900 tabular-nums sm:px-6">{point.total}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : (
                <div className="p-4 sm:p-6">
                    <div className="flex gap-2">
                        {/* y-axis */}
                        <div className="flex h-52 flex-col justify-between pb-0 text-right text-[11px] text-slate-400 tabular-nums" aria-hidden="true">
                            {ticks.map((tick) => (
                                <span key={tick} className="-translate-y-1/2 leading-none first:translate-y-0 last:translate-y-0">
                                    {tick}
                                </span>
                            ))}
                        </div>

                        <div className="relative min-w-0 flex-1">
                            {/* gridlines */}
                            <div className="pointer-events-none absolute inset-x-0 top-0 flex h-52 flex-col justify-between" aria-hidden="true">
                                {ticks.map((tick) => (
                                    <div key={tick} className="h-px bg-slate-100" />
                                ))}
                            </div>

                            {/* columns */}
                            <div
                                className="relative flex h-52 items-end gap-0.5"
                                role="img"
                                aria-label={`Bookings received per period, ${rangeLabel}. Use the Table button for the numbers.`}
                            >
                                {trend.map((point, index) => (
                                    <div
                                        key={point.key}
                                        className="group relative flex h-full min-w-0 flex-1 cursor-default items-end justify-center"
                                        onMouseEnter={() => setActive(index)}
                                        onMouseLeave={() => setActive(null)}
                                    >
                                        <div
                                            className={cn('w-full max-w-6 rounded-t transition-colors', active === index ? 'bg-brand-700' : 'bg-brand-500')}
                                            style={{ height: point.total ? `${(point.total / max) * 100}%` : 0, minHeight: point.total ? 3 : 0 }}
                                        />
                                        {active === index && (
                                            <div
                                                className={cn(
                                                    'pointer-events-none absolute bottom-full z-10 mb-1 rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs whitespace-nowrap text-white shadow-lg',
                                                    index < trend.length / 3
                                                        ? 'left-0'
                                                        : index > (trend.length * 2) / 3
                                                          ? 'right-0'
                                                          : 'left-1/2 -translate-x-1/2',
                                                )}
                                                style={{ bottom: `calc(${(point.total / max) * 100}% + 0.25rem)` }}
                                            >
                                                <p className="text-slate-300">{point.tooltip}</p>
                                                <p className="font-semibold">
                                                    {point.total} {point.total === 1 ? 'booking' : 'bookings'}
                                                </p>
                                            </div>
                                        )}
                                    </div>
                                ))}
                            </div>

                            {/* x-axis labels */}
                            <div className="mt-2 flex gap-0.5 text-[11px] text-slate-400" aria-hidden="true">
                                {trend.map((point, index) => (
                                    <span key={point.key} className="min-w-0 flex-1 overflow-visible text-center whitespace-nowrap">
                                        {index % labelEvery === 0 ? point.label : ''}
                                    </span>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </Card>
    );
}

/** Horizontal bars with the number at the end; each row can link to the filtered list. */
function BarList({ items, empty, hideZero = false }) {
    const shown = hideZero ? items.filter((item) => item.total > 0) : items;
    const max = Math.max(...items.map((item) => item.total), 1);

    if (!shown.length || shown.every((item) => item.total === 0)) {
        return <EmptyState icon={BarChart3} title={empty} />;
    }

    return (
        <ul className="space-y-4 p-4 sm:p-6">
            {shown.map((item) => {
                const row = (
                    <>
                        <div className="flex items-center justify-between gap-3 text-sm">
                            <span className="truncate font-medium text-slate-700 group-hover:text-brand-700">{item.label}</span>
                            <span className="font-semibold text-slate-900 tabular-nums">{item.total}</span>
                        </div>
                        <div className="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                            <div className={cn('h-full rounded-full', item.barClass ?? 'bg-brand-500')} style={{ width: `${(item.total / max) * 100}%` }} />
                        </div>
                    </>
                );

                return (
                    <li key={item.value}>
                        {item.href ? (
                            <Link href={item.href} className="group block">
                                {row}
                            </Link>
                        ) : (
                            row
                        )}
                    </li>
                );
            })}
        </ul>
    );
}

function BookingRow({ booking, meta, statusLabel, changing, onChange }) {
    const actions = nextActions[booking.status] ?? [];

    return (
        <li className="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:px-6">
            <Link href={`/admin/consultations/${booking.id}`} className="flex min-w-0 flex-1 items-center gap-3 hover:opacity-80">
                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">
                    {initials(booking.full_name)}
                </span>
                <span className="min-w-0">
                    <span className="block truncate text-sm font-medium text-slate-800">{booking.full_name}</span>
                    <span className="block truncate text-xs text-slate-500">{meta}</span>
                </span>
            </Link>

            <div className="flex shrink-0 flex-wrap items-center gap-1.5 pl-12 sm:pl-0">
                <a
                    href={whatsappUrl(booking.phone)}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="rounded-lg p-1.5 text-[#25D366] ring-1 ring-slate-200 hover:bg-green-50"
                    title={`WhatsApp ${booking.phone}`}
                    aria-label={`WhatsApp ${booking.full_name}`}
                >
                    <MessageCircle className="h-4 w-4" />
                </a>
                {actions.length ? (
                    actions.map((action) => {
                        const busy = changing === `${booking.id}-${action.status}`;
                        return (
                            <button
                                key={action.status}
                                type="button"
                                disabled={changing !== null}
                                onClick={() => onChange(booking, action.status)}
                                className={cn(
                                    'inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition disabled:opacity-60',
                                    action.className,
                                )}
                            >
                                <action.icon className={cn('h-3.5 w-3.5', busy && 'animate-pulse')} />
                                {action.label}
                            </button>
                        );
                    })
                ) : (
                    <Badge tone={consultationStatusTone[booking.status]}>{statusLabel[booking.status]}</Badge>
                )}
            </div>
        </li>
    );
}

function ContentCard({ label, icon: Icon, href, counts }) {
    return (
        <Link
            href={href}
            className="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-brand-300 hover:shadow-md"
        >
            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                <Icon className="h-4 w-4" />
            </span>
            <span className="min-w-0">
                <span className="block text-lg leading-tight font-bold text-slate-900 tabular-nums">{counts.total}</span>
                <span className="block truncate text-xs text-slate-500">
                    {label} · {counts.active} live
                </span>
            </span>
        </Link>
    );
}

function ViewAll({ href }) {
    return (
        <Link href={href} className="inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:text-brand-800">
            View all <ArrowRight className="h-4 w-4" />
        </Link>
    );
}
