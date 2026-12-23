import { useState } from 'react';
import { router } from '@inertiajs/react';
import { ExternalLink, Landmark, Pencil, Plus, Trash2 } from 'lucide-react';
import { ActiveBadge } from '@/Components/Badge';
import Button from '@/Components/Button';
import Card from '@/Components/Card';
import EmptyState from '@/Components/EmptyState';
import FilterBar from '@/Components/FilterBar';
import { FeaturedSwitch } from '@/Components/HomepageFeature';
import { ConfirmDialog } from '@/Components/Modal';
import PageHeader from '@/Components/PageHeader';
import Pagination from '@/Components/Pagination';
import { Table, TBody, Td, Th, THead, Tr } from '@/Components/Table';
import AdminLayout from '@/Layouts/AdminLayout';

export default function UniversitiesIndex({ universities, filters, countries, featuredCount, maxFeatured }) {
    const [deleting, setDeleting] = useState(null);
    const [processing, setProcessing] = useState(false);

    const destroy = () => {
        router.delete(`/admin/universities/${deleting.id}`, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    return (
        <AdminLayout title="Universities">
            <PageHeader
                title="Universities"
                description={`Partner institutions across all destinations. Switch on a university to show it on the homepage (${featuredCount}/${maxFeatured} shown).`}
                actions={
                    <Button href="/admin/universities/create">
                        <Plus className="h-4 w-4" /> Add university
                    </Button>
                }
            />

            <Card>
                <FilterBar
                    url="/admin/universities"
                    filters={filters}
                    searchPlaceholder="Search name or city…"
                    selects={[
                        { name: 'country', placeholder: 'All countries', options: countries.map((c) => ({ value: String(c.id), label: c.name })) },
                        {
                            name: 'status',
                            placeholder: 'All statuses',
                            options: [
                                { value: 'active', label: 'Active' },
                                { value: 'inactive', label: 'Inactive' },
                                { value: 'featured', label: 'On homepage' },
                            ],
                        },
                    ]}
                />

                {universities.data.length ? (
                    <Table>
                        <THead>
                            <Th>University</Th>
                            <Th>Country</Th>
                            <Th>World rank</Th>
                            <Th>Courses</Th>
                            <Th>Status</Th>
                            <Th>Show on homepage</Th>
                            <Th className="text-right">Actions</Th>
                        </THead>
                        <TBody>
                            {universities.data.map((university) => (
                                <Tr key={university.id}>
                                    <Td>
                                        <div className="flex items-center gap-3">
                                            <span className="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-brand-50 text-brand-600 ring-1 ring-slate-200">
                                                {university.logo_url ? (
                                                    <img src={university.logo_url} alt="" className="h-full w-full object-contain" />
                                                ) : (
                                                    <Landmark className="h-4 w-4" />
                                                )}
                                            </span>
                                            <div className="min-w-0">
                                                <p className="max-w-64 truncate font-medium text-slate-800">{university.name}</p>
                                                <p className="flex max-w-64 items-center gap-1 truncate text-xs text-slate-500">
                                                    {university.city || '—'}
                                                    {university.website && (
                                                        <a href={university.website} target="_blank" rel="noreferrer" className="text-brand-600 hover:text-brand-800" aria-label="Website">
                                                            <ExternalLink className="h-3 w-3" />
                                                        </a>
                                                    )}
                                                </p>
                                            </div>
                                        </div>
                                    </Td>
                                    <Td className="whitespace-nowrap">{university.country?.name}</Td>
                                    <Td>{university.world_ranking ? `#${university.world_ranking}` : '—'}</Td>
                                    <Td>{university.courses_count}</Td>
                                    <Td>
                                        <ActiveBadge active={university.is_active} />
                                    </Td>
                                    <Td>
                                        <FeaturedSwitch
                                            record={university}
                                            url={`/admin/universities/${university.id}/featured`}
                                            limitReached={featuredCount >= maxFeatured}
                                            maxFeatured={maxFeatured}
                                            noun="universities"
                                        />
                                    </Td>
                                    <Td>
                                        <div className="flex justify-end gap-1">
                                            <Button href={`/admin/universities/${university.id}/edit`} variant="ghost" size="icon" aria-label="Edit">
                                                <Pencil className="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                className="hover:bg-red-50! hover:text-red-600!"
                                                onClick={() => setDeleting(university)}
                                                aria-label="Delete"
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </Td>
                                </Tr>
                            ))}
                        </TBody>
                    </Table>
                ) : (
                    <EmptyState icon={Landmark} title="No universities found" description="Try changing your filters or add a new university." />
                )}

                <Pagination meta={universities} />
            </Card>

            <ConfirmDialog
                show={!!deleting}
                onClose={() => setDeleting(null)}
                onConfirm={destroy}
                processing={processing}
                title="Delete university?"
                message={`"${deleting?.name}" will be permanently deleted.`}
            />
        </AdminLayout>
    );
}
