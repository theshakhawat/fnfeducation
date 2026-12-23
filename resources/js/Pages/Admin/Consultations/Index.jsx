import { CalendarCheck2, Download, Eye } from 'lucide-react';
import Badge from '@/Components/Badge';
import Button from '@/Components/Button';
import Card from '@/Components/Card';
import EmptyState from '@/Components/EmptyState';
import FilterBar from '@/Components/FilterBar';
import PageHeader from '@/Components/PageHeader';
import Pagination from '@/Components/Pagination';
import { Table, TBody, Td, Th, THead, Tr } from '@/Components/Table';
import AdminLayout from '@/Layouts/AdminLayout';
import { consultationStatusTone, formatTime } from '@/lib/consultations';
import { formatDate } from '@/lib/utils';

export default function ConsultationsIndex({ consultations, filters, statuses, levels }) {
    const statusLabel = Object.fromEntries(statuses.map((s) => [s.value, s.label]));
    const levelLabel = Object.fromEntries(levels.map((l) => [l.value, l.label]));
    const activeFilters = Object.fromEntries(Object.entries(filters ?? {}).filter(([, value]) => value));
    const hasFilters = Object.keys(activeFilters).length > 0;
    const exportQuery = new URLSearchParams(activeFilters).toString();

    return (
        <AdminLayout title="Consultations">
            <PageHeader
                title="Consultations"
                description="Office visits booked from the website."
                actions={
                    <Button
                        external
                        href={`/admin/consultations/export${exportQuery ? `?${exportQuery}` : ''}`}
                        target="_self"
                        download
                        variant="secondary"
                        className={consultations.total ? undefined : 'pointer-events-none opacity-50'}
                        aria-disabled={!consultations.total}
                        title={hasFilters ? 'Exports the bookings matching your search and filters' : 'Exports all bookings'}
                    >
                        <Download className="h-4 w-4" />
                        {hasFilters ? `Export ${consultations.total} filtered` : `Export all (${consultations.total})`}
                    </Button>
                }
            />

            <Card>
                <FilterBar
                    url="/admin/consultations"
                    filters={filters}
                    searchPlaceholder="Search name, phone or email…"
                    selects={[
                        { name: 'status', placeholder: 'All statuses', options: statuses },
                        {
                            name: 'when',
                            placeholder: 'All dates',
                            options: [
                                { value: 'today', label: 'Today' },
                                { value: 'upcoming', label: 'Upcoming' },
                                { value: 'past', label: 'Past' },
                            ],
                        },
                    ]}
                />

                {consultations.data.length ? (
                    <Table>
                        <THead>
                            <Th>Student</Th>
                            <Th>Destination</Th>
                            <Th>Level</Th>
                            <Th>Visit</Th>
                            <Th>Status</Th>
                            <Th className="text-right">Actions</Th>
                        </THead>
                        <TBody>
                            {consultations.data.map((consultation) => (
                                <Tr key={consultation.id}>
                                    <Td>
                                        <p className="max-w-52 truncate font-medium text-slate-800">{consultation.full_name}</p>
                                        <p className="max-w-52 truncate text-xs text-slate-500">{consultation.phone}</p>
                                    </Td>
                                    <Td className="whitespace-nowrap">{consultation.country?.name ?? '—'}</Td>
                                    <Td>
                                        <p className="whitespace-nowrap">{levelLabel[consultation.study_level] ?? consultation.study_level}</p>
                                        {consultation.course && <p className="max-w-52 truncate text-xs text-slate-500">{consultation.course.title}</p>}
                                    </Td>
                                    <Td className="whitespace-nowrap">
                                        <p className="font-medium text-slate-800">{formatDate(consultation.preferred_date)}</p>
                                        <p className="text-xs text-slate-500">{formatTime(consultation.preferred_time)}</p>
                                    </Td>
                                    <Td>
                                        <Badge tone={consultationStatusTone[consultation.status]}>{statusLabel[consultation.status]}</Badge>
                                    </Td>
                                    <Td>
                                        <div className="flex justify-end">
                                            <Button href={`/admin/consultations/${consultation.id}`} variant="soft" size="sm">
                                                <Eye className="h-4 w-4" /> View
                                            </Button>
                                        </div>
                                    </Td>
                                </Tr>
                            ))}
                        </TBody>
                    </Table>
                ) : (
                    <EmptyState icon={CalendarCheck2} title="No consultations found" description="Bookings from the website will appear here." />
                )}

                <Pagination meta={consultations} />
            </Card>
        </AdminLayout>
    );
}
