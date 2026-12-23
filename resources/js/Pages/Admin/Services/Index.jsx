import { useState } from 'react';
import { router } from '@inertiajs/react';
import { LayoutGrid, Pencil, Plus, Trash2 } from 'lucide-react';
import { ActiveBadge } from '@/Components/Badge';
import Button from '@/Components/Button';
import Card from '@/Components/Card';
import EmptyState from '@/Components/EmptyState';
import FilterBar from '@/Components/FilterBar';
import { ConfirmDialog } from '@/Components/Modal';
import PageHeader from '@/Components/PageHeader';
import Pagination from '@/Components/Pagination';
import { Table, TBody, Td, Th, THead, Tr } from '@/Components/Table';
import AdminLayout from '@/Layouts/AdminLayout';
import { ServiceIcon } from '@/lib/serviceIcons';

export default function ServicesIndex({ services, filters }) {
    const [deleting, setDeleting] = useState(null);
    const [processing, setProcessing] = useState(false);

    const destroy = () => {
        router.delete(`/admin/services/${deleting.id}`, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    return (
        <AdminLayout title="Services">
            <PageHeader
                title="Services"
                description="Services shown on the website's Our Services page and homepage."
                actions={
                    <Button href="/admin/services/create">
                        <Plus className="h-4 w-4" /> Add service
                    </Button>
                }
            />

            <Card>
                <FilterBar
                    url="/admin/services"
                    filters={filters}
                    searchPlaceholder="Search services…"
                    selects={[
                        {
                            name: 'status',
                            placeholder: 'All statuses',
                            options: [
                                { value: 'active', label: 'Active' },
                                { value: 'inactive', label: 'Inactive' },
                            ],
                        },
                    ]}
                />

                {services.data.length ? (
                    <Table>
                        <THead>
                            <Th>Order</Th>
                            <Th>Service</Th>
                            <Th>Status</Th>
                            <Th className="text-right">Actions</Th>
                        </THead>
                        <TBody>
                            {services.data.map((service) => (
                                <Tr key={service.id}>
                                    <Td className="w-20 text-slate-500 tabular-nums">{service.sort_order}</Td>
                                    <Td>
                                        <div className="flex items-center gap-3">
                                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                                <ServiceIcon name={service.icon} className="h-5 w-5" />
                                            </span>
                                            <div className="min-w-0">
                                                <p className="max-w-md truncate font-medium text-slate-800">{service.title}</p>
                                                <p className="max-w-md truncate text-xs text-slate-500">{service.short_description}</p>
                                            </div>
                                        </div>
                                    </Td>
                                    <Td>
                                        <ActiveBadge active={service.is_active} />
                                    </Td>
                                    <Td>
                                        <div className="flex justify-end gap-1">
                                            <Button href={`/admin/services/${service.id}/edit`} variant="ghost" size="icon" aria-label="Edit">
                                                <Pencil className="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                className="hover:bg-red-50! hover:text-red-600!"
                                                onClick={() => setDeleting(service)}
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
                    <EmptyState
                        icon={LayoutGrid}
                        title="No services found"
                        description="Add the services you offer to students."
                        action={
                            <Button href="/admin/services/create" size="sm">
                                <Plus className="h-4 w-4" /> Add service
                            </Button>
                        }
                    />
                )}

                <Pagination meta={services} />
            </Card>

            <ConfirmDialog
                show={!!deleting}
                onClose={() => setDeleting(null)}
                onConfirm={destroy}
                processing={processing}
                title="Delete service?"
                message={`"${deleting?.title}" will be removed from the website.`}
            />
        </AdminLayout>
    );
}
