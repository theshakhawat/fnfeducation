import { useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2, Users as UsersIcon } from 'lucide-react';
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
import { formatDate, initials } from '@/lib/utils';

export default function UsersIndex({ users, filters }) {
    const { auth } = usePage().props;
    const [deleting, setDeleting] = useState(null);
    const [processing, setProcessing] = useState(false);

    const destroy = () => {
        router.delete(`/admin/users/${deleting.id}`, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    return (
        <AdminLayout title="Admins">
            <PageHeader
                title="Admins"
                description="People who can sign in and manage the website."
                actions={
                    <Button href="/admin/users/create">
                        <Plus className="h-4 w-4" /> Add admin
                    </Button>
                }
            />

            <Card>
                <FilterBar
                    url="/admin/users"
                    filters={filters}
                    searchPlaceholder="Search name, email or phone…"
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

                {users.data.length ? (
                    <Table>
                        <THead>
                            <Th>Admin</Th>
                            <Th>Phone</Th>
                            <Th>Status</Th>
                            <Th>Added</Th>
                            <Th className="text-right">Actions</Th>
                        </THead>
                        <TBody>
                            {users.data.map((user) => (
                                <Tr key={user.id}>
                                    <Td>
                                        <div className="flex items-center gap-3">
                                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">
                                                {initials(user.name)}
                                            </span>
                                            <div className="min-w-0">
                                                <p className="max-w-52 truncate font-medium text-slate-800">
                                                    {user.name}
                                                    {user.id === auth.user.id && <span className="ml-1 text-xs text-brand-600">(you)</span>}
                                                </p>
                                                <p className="max-w-52 truncate text-xs text-slate-500">{user.email}</p>
                                            </div>
                                        </div>
                                    </Td>
                                    <Td className="whitespace-nowrap">{user.phone || '—'}</Td>
                                    <Td>
                                        <ActiveBadge active={user.is_active} />
                                    </Td>
                                    <Td className="whitespace-nowrap">{formatDate(user.created_at)}</Td>
                                    <Td>
                                        <div className="flex justify-end gap-1">
                                            <Button href={`/admin/users/${user.id}/edit`} variant="ghost" size="icon" aria-label="Edit">
                                                <Pencil className="h-4 w-4" />
                                            </Button>
                                            {user.id !== auth.user.id && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    className="hover:bg-red-50! hover:text-red-600!"
                                                    onClick={() => setDeleting(user)}
                                                    aria-label="Delete"
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </Button>
                                            )}
                                        </div>
                                    </Td>
                                </Tr>
                            ))}
                        </TBody>
                    </Table>
                ) : (
                    <EmptyState icon={UsersIcon} title="No admins found" description="Try changing your search or filters." />
                )}

                <Pagination meta={users} />
            </Card>

            <ConfirmDialog
                show={!!deleting}
                onClose={() => setDeleting(null)}
                onConfirm={destroy}
                processing={processing}
                title="Delete admin?"
                message={`"${deleting?.name}" will no longer be able to sign in.`}
            />
        </AdminLayout>
    );
}
