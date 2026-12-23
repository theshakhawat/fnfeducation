import { useState } from 'react';
import { router } from '@inertiajs/react';
import { Globe2, Pencil, Plus, Trash2 } from 'lucide-react';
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

export default function CountriesIndex({ countries, filters, featuredCount, maxFeatured }) {
    const [deleting, setDeleting] = useState(null);
    const [processing, setProcessing] = useState(false);

    const destroy = () => {
        router.delete(`/admin/countries/${deleting.id}`, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    const limitReached = featuredCount >= maxFeatured;

    return (
        <AdminLayout title="Countries">
            <PageHeader
                title="Countries"
                description={`Study destinations offered to students. Switch on a country to show it on the homepage (${featuredCount}/${maxFeatured} shown).`}
                actions={
                    <Button href="/admin/countries/create">
                        <Plus className="h-4 w-4" /> Add country
                    </Button>
                }
            />

            <Card>
                <FilterBar
                    url="/admin/countries"
                    filters={filters}
                    searchPlaceholder="Search name or code…"
                    selects={[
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

                {countries.data.length ? (
                    <Table>
                        <THead>
                            <Th>Country</Th>
                            <Th>Code</Th>
                            <Th>Universities</Th>
                            <Th>Status</Th>
                            <Th>Show on homepage</Th>
                            <Th className="text-right">Actions</Th>
                        </THead>
                        <TBody>
                            {countries.data.map((country) => (
                                <Tr key={country.id}>
                                    <Td>
                                        <div className="flex items-center gap-3">
                                            <span className="flex h-9 w-12 shrink-0 items-center justify-center overflow-hidden rounded-md bg-brand-50 text-brand-600 ring-1 ring-slate-200">
                                                {country.flag_url ? (
                                                    <img src={country.flag_url} alt="" className="h-full w-full object-cover" />
                                                ) : (
                                                    <Globe2 className="h-4 w-4" />
                                                )}
                                            </span>
                                            <div className="min-w-0">
                                                <p className="max-w-60 truncate font-medium text-slate-800">{country.name}</p>
                                                <p className="max-w-60 truncate text-xs text-slate-500">/{country.slug}</p>
                                            </div>
                                        </div>
                                    </Td>
                                    <Td>{country.code || '—'}</Td>
                                    <Td>{country.universities_count}</Td>
                                    <Td>
                                        <ActiveBadge active={country.is_active} />
                                    </Td>
                                    <Td>
                                        <FeaturedSwitch
                                            record={country}
                                            url={`/admin/countries/${country.id}/featured`}
                                            limitReached={limitReached}
                                            maxFeatured={maxFeatured}
                                            noun="countries"
                                        />
                                    </Td>
                                    <Td>
                                        <div className="flex justify-end gap-1">
                                            <Button href={`/admin/countries/${country.id}/edit`} variant="ghost" size="icon" aria-label="Edit">
                                                <Pencil className="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                className="hover:bg-red-50! hover:text-red-600!"
                                                onClick={() => setDeleting(country)}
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
                        icon={Globe2}
                        title="No countries found"
                        description="Add your first study destination."
                        action={
                            <Button href="/admin/countries/create" size="sm">
                                <Plus className="h-4 w-4" /> Add country
                            </Button>
                        }
                    />
                )}

                <Pagination meta={countries} />
            </Card>

            <ConfirmDialog
                show={!!deleting}
                onClose={() => setDeleting(null)}
                onConfirm={destroy}
                processing={processing}
                title="Delete country?"
                message={`"${deleting?.name}" will be permanently deleted.`}
            />
        </AdminLayout>
    );
}
