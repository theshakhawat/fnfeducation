import { useEffect, useRef, useState } from 'react';
import { Link, router, usePoll } from '@inertiajs/react';
import { ArrowDownRight, ArrowUpRight, BarChart3, ChevronRight, Eye, Radio, Search, Table2, Trash2, User, Users, X } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { BarList, chartColors, ColumnChart, DonutChart, LineChart } from '@/Components/Charts';
import CountryFlag from '@/Components/CountryFlag';
import EmptyState from '@/Components/EmptyState';
import { ConfirmDialog } from '@/Components/Modal';
import PageHeader from '@/Components/PageHeader';
import Pagination from '@/Components/Pagination';
import { Table, TBody, Td, Th, THead, Tr } from '@/Components/Table';
import AdminLayout from '@/Layouts/AdminLayout';
import { cleanQuery } from '@/lib/site';
import { cn } from '@/lib/utils';
import { deviceIcons, deviceSummary } from '@/lib/visitors';

const INDEX_URL = '/admin/visitors';
const DEFAULT_RANGE = 30;
const LIST_PROPS = ['filters', 'visitors'];
const RANGE_PROPS = ['filters', 'daily', 'devices', 'countries', 'sources', 'topPages'];

const dailySeries = [
    { key: 'visitors', label: 'Visitors', color: chartColors.green },
    { key: 'page_views', label: 'Page views', color: chartColors.blue },
];
const deviceColors = { mobile: chartColors.green, desktop: chartColors.blue, tablet: chartColors.pink };
const sourceColors = [chartColors.green, chartColors.blue, chartColors.pink, chartColors.amber, chartColors.violet];

export default function VisitorsIndex({ filters, ranges, summary, visitors, daily, monthly, devices, countries, sources, topPages }) {
    const [loading, setLoading] = useState([]);
    const [search, setSearch] = useState(filters.search ?? '');
    const [confirming, setConfirming] = useState(false);
    const [clearing, setClearing] = useState(false);
    const rangeLabel = `last ${filters.range} days`;

    // Keep "Online now" and the list fresh while the page is open.
    usePoll(60000, { only: ['summary', 'visitors'] });

    // Changes not answered yet: a second quick click cancels the first request, so it must ask for both.
    const pending = useRef({ changes: {}, only: [] });

    /** Change some filters, keep the others in the address, and reload only the `props` they affect. */
    const visit = (newChanges, props) => {
        const changes = { ...pending.current.changes, ...newChanges };
        const only = [...new Set([...pending.current.only, ...props])];
        const query = { ...filters, search, page: visitors.current_page, ...changes };
        pending.current = { changes, only };

        router.get(
            INDEX_URL,
            cleanQuery({
                ...query,
                search: query.search.trim(),
                range: query.range === DEFAULT_RANGE ? null : query.range,
                page: query.page > 1 ? query.page : null,
            }),
            {
                only,
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setLoading(only),
                onFinish: (finished) => {
                    if (!finished.interrupted) {
                        pending.current = { changes: {}, only: [] };
                        setLoading([]);
                    }
                },
            },
        );
    };

    const filterList = (changes) => visit({ page: 1, ...changes }, LIST_PROPS);
    const toggle = (name, value) => filterList({ [name]: filters[name] === value ? null : value });

    // Search 300 ms after the last keystroke.
    const appliedSearch = useRef(search.trim());
    const latestFilterList = useRef(filterList);
    useEffect(() => {
        latestFilterList.current = filterList;
    });
    useEffect(() => {
        if (search.trim() === appliedSearch.current) return undefined;

        const timer = setTimeout(() => {
            appliedSearch.current = search.trim();
            latestFilterList.current({ search });
        }, 300);

        return () => clearTimeout(timer);
    }, [search]);

    const clearLog = () =>
        router.delete(INDEX_URL, {
            onStart: () => setClearing(true),
            onFinish: () => {
                setClearing(false);
                setConfirming(false);
            },
        });

    const hasFilters = Boolean(filters.device || filters.country || filters.search);
    const resetFilters = () => {
        appliedSearch.current = '';
        setSearch('');
        filterList({ device: null, country: null, search: '' });
    };
    const statsClass = cn('transition-opacity', loading.includes('daily') && 'opacity-50');

    return (
        <AdminLayout title="Visitors">
            <PageHeader
                title="Visitors"
                description="People who opened the website: where they are, what they used and the pages they saw."
                actions={
                    <>
                        <div className="flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-slate-200" role="radiogroup" aria-label="Period">
                            {ranges.map((days) => (
                                <button
                                    key={days}
                                    type="button"
                                    role="radio"
                                    aria-checked={filters.range === days}
                                    onClick={() => filters.range !== days && visit({ range: days }, RANGE_PROPS)}
                                    className={cn(
                                        'rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition',
                                        filters.range === days ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100',
                                    )}
                                >
                                    {days} days
                                </button>
                            ))}
                        </div>
                        {summary.total > 0 && (
                            <Button variant="danger" onClick={() => setConfirming(true)}>
                                <Trash2 className="h-4 w-4" /> Clear log
                            </Button>
                        )}
                    </>
                }
            />

            <div className="grid grid-cols-1 gap-4 min-[420px]:grid-cols-2 xl:grid-cols-4">
                <Stat label="Online now" value={summary.online} icon={Radio} footer="Seen in the last 5 minutes" />
                <Stat label="Visitors today" value={summary.today} icon={User} footer="Different people today" />
                <Stat label="Visitors this month" value={summary.month} icon={Users} footer={<MonthChange summary={summary} />} />
                <Stat
                    label="Page views this month"
                    value={summary.month_page_views}
                    icon={Eye}
                    footer={`${summary.total.toLocaleString()} ${summary.total === 1 ? 'visitor' : 'visitors'} in total`}
                />
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-3">
                <DailyCard daily={daily} rangeLabel={rangeLabel} className={cn('lg:col-span-2', statsClass)} />
                <Card className={statsClass}>
                    <CardHeader title="Devices" description={`Visitors in the ${rangeLabel}`} />
                    {devices ? (
                        <DonutChart
                            caption="Visitors"
                            empty="No visitors in this period"
                            items={devices.map((device) => ({
                                ...device,
                                color: deviceColors[device.value],
                                active: filters.device === device.value,
                                onClick: () => toggle('device', device.value),
                            }))}
                        />
                    ) : (
                        <Skeleton />
                    )}
                </Card>

                <Card className="lg:col-span-2">
                    <CardHeader title="Visitors per month" description="Last 12 months" />
                    {monthly ? (
                        <CardBody>
                            <ColumnChart
                                points={monthly.map((month) => ({ ...month, value: month.visitors }))}
                                noun="visitors"
                                label="Visitors in each of the last 12 months"
                            />
                        </CardBody>
                    ) : (
                        <Skeleton />
                    )}
                </Card>
                <Card className={statsClass}>
                    <CardHeader title="Where they came from" description={`First visit in the ${rangeLabel}`} />
                    {sources ? (
                        <DonutChart
                            caption="New visitors"
                            empty="No new visitors in this period"
                            items={sources.map((source, index) => ({ ...source, value: source.label, color: sourceColors[index] ?? chartColors.gray }))}
                        />
                    ) : (
                        <Skeleton />
                    )}
                </Card>
            </div>

            <div className={cn('mt-6 grid gap-6 lg:grid-cols-2', statsClass)}>
                <Card>
                    <CardHeader title="Top countries" description="Click a country to list its visitors" />
                    {countries ? (
                        <BarList
                            empty="No visitors in this period"
                            items={countries.map((country) => ({
                                value: country.code ?? country.name,
                                label: country.name,
                                total: country.total,
                                icon: <CountryFlag code={country.code} />,
                                active: country.code !== null && filters.country === country.code,
                                onClick: country.code ? () => toggle('country', country.code) : undefined,
                            }))}
                        />
                    ) : (
                        <Skeleton />
                    )}
                </Card>
                <Card>
                    <CardHeader title="Most viewed pages" description={`Page views, ${rangeLabel}`} />
                    {topPages ? (
                        <BarList
                            empty="No page views in this period"
                            items={topPages.map((page) => ({ value: page.path, label: page.path, total: page.total, labelClass: 'font-mono text-xs' }))}
                        />
                    ) : (
                        <Skeleton />
                    )}
                </Card>
            </div>

            <Card className="mt-6">
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-wrap items-center gap-3">
                        <DeviceTabs devices={devices} active={filters.device} onChange={(device) => filterList({ device })} />
                        {filters.country && (
                            <button
                                type="button"
                                onClick={() => filterList({ country: null })}
                                className="inline-flex items-center gap-2 rounded-full bg-brand-50 px-3 py-1.5 text-sm font-medium text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100"
                                aria-label="Remove the country filter"
                            >
                                <CountryFlag code={filters.country} />
                                {countryName(filters.country)}
                                <X className="h-3.5 w-3.5" />
                            </button>
                        )}
                    </div>
                    <div className="relative w-full lg:max-w-xs">
                        <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            type="search"
                            value={search}
                            maxLength={100}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search IP, city, ISP, page…"
                            aria-label="Search visitors"
                            className="h-10 w-full rounded-lg border border-slate-200 bg-white pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 focus:outline-none"
                        />
                    </div>
                </div>

                <div className={cn('transition-opacity', loading.includes('visitors') && 'opacity-50')} aria-busy={loading.includes('visitors')}>
                    {visitors.data.length ? (
                        <VisitorTable visitors={visitors.data} />
                    ) : (
                        <EmptyState
                            icon={Users}
                            title={hasFilters ? 'No visitors match your filters' : 'No visitors yet'}
                            description={hasFilters ? 'Try another search, device or country.' : 'People who open the website will show here.'}
                            action={
                                hasFilters && (
                                    <Button variant="secondary" onClick={resetFilters}>
                                        Clear filters
                                    </Button>
                                )
                            }
                        />
                    )}
                    <Pagination
                        meta={visitors}
                        onVisit={(url) => visit({ page: Number(new URL(url, window.location.origin).searchParams.get('page') ?? 1) }, LIST_PROPS)}
                    />
                </div>
            </Card>

            <ConfirmDialog
                show={confirming}
                onClose={() => setConfirming(false)}
                onConfirm={clearLog}
                processing={clearing}
                title="Clear the whole visitor log?"
                message={`ALL ${summary.total.toLocaleString()} visitors and their page views will be permanently deleted, including any hidden by your filters. Bookings, messages and other data are not affected.`}
                confirmText="Clear log"
            />
        </AdminLayout>
    );
}

function countryName(code) {
    try {
        return new Intl.DisplayNames(['en'], { type: 'region' }).of(code) ?? code;
    } catch {
        return code;
    }
}

function Stat({ label, value, icon: Icon, footer }) {
    return (
        <div className="flex flex-col justify-between gap-3 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-sm font-medium text-slate-500">{label}</p>
                    <p className="mt-1 text-3xl font-bold tracking-tight text-slate-900 tabular-nums">{value.toLocaleString()}</p>
                </div>
                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                    <Icon className="h-5 w-5" />
                </span>
            </div>
            <div className="text-xs text-slate-500">{footer}</div>
        </div>
    );
}

/** This month against the same days last month, in words as well as colour. */
function MonthChange({ summary }) {
    const { month, month_change: change } = summary;

    if (change === null) {
        return month > 0 ? 'New: no visitors in the same days last month' : 'No visitors in the same days last month';
    }
    if (change === 0) {
        return 'Same as the same days last month';
    }

    const Icon = change > 0 ? ArrowUpRight : ArrowDownRight;

    return (
        <span className="inline-flex flex-wrap items-center gap-1">
            <span className={cn('inline-flex items-center gap-0.5 font-semibold', change > 0 ? 'text-brand-700' : 'text-red-600')}>
                <Icon className="h-3.5 w-3.5" />
                {change > 0 ? 'Up' : 'Down'} {Math.abs(change)}%
            </span>
            vs. same days last month
        </span>
    );
}

function DailyCard({ daily, rangeLabel, className }) {
    const [asTable, setAsTable] = useState(false);

    return (
        <Card className={className}>
            <CardHeader
                title="Visitors per day"
                description={`Different visitors and the pages they opened, ${rangeLabel}`}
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
            {!daily && <Skeleton />}
            {daily && (
                <CardBody>
                    <dl className="mb-6 flex gap-8">
                        {dailySeries.map((series) => (
                            <div key={series.key}>
                                <dt className="flex items-center gap-2 text-xs text-slate-500">
                                    <span className="h-0.5 w-4 rounded" style={{ backgroundColor: series.color }} /> {series.label}
                                </dt>
                                <dd className="text-xl font-bold text-slate-900 tabular-nums">
                                    {(series.key === 'visitors' ? daily.total_visitors : daily.total_page_views).toLocaleString()}
                                </dd>
                            </div>
                        ))}
                    </dl>
                    {asTable ? (
                        <div className="max-h-64 overflow-y-auto">
                            <table className="w-full text-sm">
                                <thead className="sticky top-0 bg-slate-50 text-left text-xs text-slate-500 uppercase">
                                    <tr>
                                        <th className="px-3 py-2 font-medium">Day</th>
                                        <th className="px-3 py-2 text-right font-medium">Visitors</th>
                                        <th className="px-3 py-2 text-right font-medium">Page views</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {daily.days.toReversed().map((day) => (
                                        <tr key={day.key}>
                                            <td className="px-3 py-2 text-slate-700">{day.tooltip}</td>
                                            <td className="px-3 py-2 text-right font-semibold text-slate-900 tabular-nums">{day.visitors}</td>
                                            <td className="px-3 py-2 text-right text-slate-700 tabular-nums">{day.page_views}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <LineChart
                            points={daily.days}
                            series={dailySeries}
                            label={`Visitors and page views per day, ${rangeLabel}. Use the Table button for the numbers.`}
                        />
                    )}
                </CardBody>
            )}
        </Card>
    );
}

function DeviceTabs({ devices, active, onChange }) {
    const total = devices?.reduce((sum, device) => sum + device.total, 0);
    const count = (value) => devices?.find((device) => device.value === value)?.total;
    const tabs = [
        { value: null, label: 'All', total },
        { value: 'mobile', label: 'Mobile', total: count('mobile') },
        { value: 'desktop', label: 'Desktop', total: count('desktop') },
        { value: 'tablet', label: 'Tablet', total: count('tablet') },
    ];

    return (
        <div className="flex max-w-full gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1" role="group" aria-label="Device">
            {tabs.map((tab) => (
                <button
                    key={tab.label}
                    type="button"
                    aria-pressed={active === tab.value}
                    onClick={() => active !== tab.value && onChange(tab.value)}
                    className={cn(
                        'rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap',
                        active === tab.value ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-800',
                    )}
                >
                    {tab.label}
                    <span className="ml-1.5 text-xs text-slate-500 tabular-nums">{tab.total?.toLocaleString() ?? '…'}</span>
                </button>
            ))}
        </div>
    );
}

function VisitorTable({ visitors }) {
    return (
        <Table className="min-w-[960px]!">
            <THead>
                <Th>Location · IP</Th>
                <Th>Internet provider</Th>
                <Th>Device</Th>
                <Th>Came from</Th>
                <Th>Last page</Th>
                <Th className="text-right">Pages</Th>
                <Th className="text-right">Last seen</Th>
            </THead>
            <TBody>
                {visitors.map((visitor) => {
                    const DeviceIcon = deviceIcons[visitor.device];

                    return (
                        <Tr key={visitor.id} className="cursor-pointer" onClick={() => router.visit(`${INDEX_URL}/${visitor.id}`)}>
                            <Td>
                                <Link href={`${INDEX_URL}/${visitor.id}`} onClick={(e) => e.stopPropagation()} className="block">
                                    <span className="flex max-w-56 items-center gap-2">
                                        {visitor.country && <CountryFlag code={visitor.country_code} />}
                                        <span className="truncate">
                                            {visitor.country ? (
                                                <span className="font-medium text-slate-800">{visitor.country}</span>
                                            ) : (
                                                <span className="text-slate-500">Locating…</span>
                                            )}
                                            {visitor.city && <span className="text-slate-500"> · {visitor.city}</span>}
                                        </span>
                                    </span>
                                    <span className="mt-0.5 block font-mono text-xs text-slate-500">{visitor.ip}</span>
                                </Link>
                            </Td>
                            <Td>
                                <p className="max-w-40 truncate" title={visitor.isp ?? undefined}>
                                    {visitor.isp ?? '—'}
                                </p>
                            </Td>
                            <Td className="whitespace-nowrap">
                                <span className="flex items-center gap-2">
                                    <DeviceIcon className="h-4 w-4 shrink-0 text-slate-400" aria-label={visitor.device_label} />
                                    {deviceSummary(visitor)}
                                </span>
                            </Td>
                            <Td>
                                <p className="max-w-32 truncate" title={visitor.source}>
                                    {visitor.source}
                                </p>
                            </Td>
                            <Td>
                                <p className="max-w-44 truncate font-mono text-xs" title={visitor.last_page}>
                                    {visitor.last_page}
                                </p>
                            </Td>
                            <Td className="text-right font-semibold text-slate-900 tabular-nums">{visitor.page_views.toLocaleString()}</Td>
                            <Td className="text-right whitespace-nowrap">
                                <span className="inline-flex items-center gap-1.5 text-xs text-slate-500" title={new Date(visitor.last_seen_at).toLocaleString('en-GB')}>
                                    {visitor.online && <span className="h-2 w-2 rounded-full bg-brand-500" role="img" aria-label="Online now" />}
                                    {visitor.last_seen}
                                    <ChevronRight className="h-4 w-4 text-slate-300" />
                                </span>
                            </Td>
                        </Tr>
                    );
                })}
            </TBody>
        </Table>
    );
}

function Skeleton() {
    return (
        <div className="animate-pulse space-y-4 p-4 sm:p-6" role="status" aria-label="Loading">
            <div className="h-4 w-1/3 rounded bg-slate-100" />
            <div className="h-40 rounded-lg bg-slate-100" />
            <div className="h-4 w-2/3 rounded bg-slate-100" />
        </div>
    );
}
