import { Link } from '@inertiajs/react';
import { ArrowLeft, Clock, ExternalLink, FileText } from 'lucide-react';
import Badge from '@/Components/Badge';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import CountryFlag from '@/Components/CountryFlag';
import EmptyState from '@/Components/EmptyState';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate } from '@/lib/utils';
import { deviceIcons } from '@/lib/visitors';

const formatDateTime = (value) => formatDate(value, { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true });

export default function VisitorShow({ visitor, pages }) {
    const DeviceIcon = deviceIcons[visitor.device];
    const place = [visitor.city, visitor.region, visitor.country].filter(Boolean).join(', ') || 'Locating…';

    return (
        <AdminLayout title="Visitor details">
            <Link href="/admin/visitors" className="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
                <ArrowLeft className="h-4 w-4" /> All visitors
            </Link>

            <div className="grid items-start gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <div className="flex items-start gap-4 border-b border-slate-100 p-4 sm:p-6">
                        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                            <DeviceIcon className="h-6 w-6" aria-label={visitor.device_label} />
                        </span>
                        <div className="min-w-0 flex-1">
                            <h1 className="flex items-center gap-2 text-lg font-bold text-slate-900">
                                <CountryFlag code={visitor.country_code} />
                                <span className="min-w-0 break-words">{place}</span>
                            </h1>
                            <p className="mt-0.5 font-mono text-sm break-all text-slate-500">{visitor.ip}</p>
                        </div>
                        {visitor.online && (
                            <Badge tone="green" className="gap-1.5">
                                <span className="h-1.5 w-1.5 rounded-full bg-brand-500" /> Online now
                            </Badge>
                        )}
                    </div>

                    <CardBody>
                        <dl className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                            <Fact label="Internet provider (ISP)">{visitor.isp ?? '—'}</Fact>
                            <Fact label="Device">{[visitor.device_label, visitor.os, visitor.browser].filter(Boolean).join(' · ')}</Fact>
                            <Fact label="Came from">
                                {visitor.referrer_url ? (
                                    <a
                                        href={visitor.referrer_url}
                                        target="_blank"
                                        rel="noopener noreferrer nofollow"
                                        title={visitor.referrer_url}
                                        className="inline-flex items-center gap-1 text-brand-700 hover:underline"
                                    >
                                        {visitor.source} <ExternalLink className="h-3.5 w-3.5 shrink-0" />
                                    </a>
                                ) : visitor.source === 'Direct' ? (
                                    'Direct (typed the address or used a bookmark)'
                                ) : (
                                    visitor.source
                                )}
                            </Fact>
                            <Fact label="First page">
                                <Path>{visitor.landing_page}</Path>
                            </Fact>
                            <Fact label="Last page">
                                <Path>{visitor.last_page}</Path>
                            </Fact>
                            <Fact label="Pages opened">{visitor.page_views.toLocaleString()}</Fact>
                            <Fact label="First visit">{formatDateTime(visitor.first_seen_at)}</Fact>
                            <Fact label="Last seen">
                                {formatDateTime(visitor.last_seen_at)} <span className="font-normal text-slate-500">({visitor.last_seen})</span>
                            </Fact>
                            <Fact label="Account">
                                {visitor.user ? (
                                    <Link href={`/admin/users/${visitor.user.id}/edit`} className="text-brand-700 hover:underline">
                                        {visitor.user.name}
                                    </Link>
                                ) : (
                                    'Guest'
                                )}
                            </Fact>
                        </dl>

                        <div className="mt-6 rounded-lg bg-slate-50 p-4">
                            <p className="text-xs text-slate-500">Browser (user agent)</p>
                            <p className="mt-1 font-mono text-xs break-all text-slate-700">{visitor.user_agent || '—'}</p>
                        </div>
                    </CardBody>
                </Card>

                <Card>
                    <CardHeader title="Pages visited" description={`Latest ${pages.length} of ${visitor.page_views.toLocaleString()}`} />
                    {pages.length ? (
                        <ul className="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto">
                            {pages.map((page) => (
                                <li key={page.id} className="flex items-start justify-between gap-3 px-4 py-3 sm:px-6">
                                    <Path>{page.path}</Path>
                                    <span className="inline-flex shrink-0 items-center gap-1 text-xs text-slate-500" title={formatDateTime(page.viewed_at)}>
                                        <Clock className="h-3.5 w-3.5" /> {page.time}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <EmptyState icon={FileText} title="No pages recorded" />
                    )}
                </Card>
            </div>
        </AdminLayout>
    );
}

function Fact({ label, children }) {
    return (
        <div className="min-w-0">
            <dt className="text-xs text-slate-500">{label}</dt>
            <dd className="mt-1 text-sm font-medium break-words text-slate-800">{children}</dd>
        </div>
    );
}

function Path({ children }) {
    return <span className="min-w-0 font-mono text-xs break-all text-slate-700">{children}</span>;
}
