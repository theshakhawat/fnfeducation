import { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { ExternalLink, Menu, Pencil, Plus, Trash2 } from 'lucide-react';
import { ActiveBadge } from '@/Components/Badge';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import EmptyState from '@/Components/EmptyState';
import { SelectInput, TextInput, Toggle } from '@/Components/Form';
import Modal, { ConfirmDialog } from '@/Components/Modal';
import PageHeader from '@/Components/PageHeader';
import { Table, TBody, Td, Th, THead, Tr } from '@/Components/Table';
import AdminLayout from '@/Layouts/AdminLayout';

export default function NavbarIndex({ items, pages, nextSortOrder, button }) {
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);
    const [processing, setProcessing] = useState(false);

    const destroy = () => {
        router.delete(`/admin/navbar/${deleting.id}`, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    const addButton = (size) => (
        <Button size={size} onClick={() => setEditing({})}>
            <Plus className="h-4 w-4" /> Add menu link
        </Button>
    );

    return (
        <AdminLayout title="Navbar">
            <PageHeader title="Navbar" description="The menu links and button at the top of every website page." actions={addButton()} />

            <div className="space-y-6">
                <Card>
                    <CardHeader title="Menu links" description="Shown left to right on computers, and top to bottom in the phone menu." />
                    {items.length ? (
                        <Table>
                            <THead>
                                <Th>Order</Th>
                                <Th>Label</Th>
                                <Th>Link</Th>
                                <Th>Status</Th>
                                <Th className="text-right">Actions</Th>
                            </THead>
                            <TBody>
                                {items.map((item) => (
                                    <Tr key={item.id}>
                                        <Td className="w-20 text-slate-500 tabular-nums">{item.sort_order}</Td>
                                        <Td className="font-medium whitespace-nowrap text-slate-800">{item.label}</Td>
                                        <Td>
                                            <span className="inline-flex max-w-xs items-center gap-1 text-sm text-slate-600">
                                                <span className="truncate">{item.url}</span>
                                                {item.open_in_new_tab && <ExternalLink className="h-3.5 w-3.5 shrink-0" aria-label="Opens in a new tab" />}
                                            </span>
                                        </Td>
                                        <Td>
                                            <ActiveBadge active={item.is_active} activeLabel="Visible" inactiveLabel="Hidden" />
                                        </Td>
                                        <Td>
                                            <div className="flex justify-end gap-1">
                                                <Button variant="ghost" size="icon" onClick={() => setEditing(item)} aria-label="Edit">
                                                    <Pencil className="h-4 w-4" />
                                                </Button>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    className="hover:bg-red-50! hover:text-red-600!"
                                                    onClick={() => setDeleting(item)}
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
                        <EmptyState icon={Menu} title="No menu links" description="The website menu is empty. Add the pages visitors should see." action={addButton('sm')} />
                    )}
                </Card>

                <HeaderButtonCard button={button} />
            </div>

            <Modal show={!!editing} onClose={() => setEditing(null)} maxWidth="max-w-lg">
                {editing && (
                    <NavItemForm
                        key={editing.id ?? 'new'}
                        item={editing.id ? editing : null}
                        pages={pages}
                        nextSortOrder={nextSortOrder}
                        onDone={() => setEditing(null)}
                    />
                )}
            </Modal>

            <ConfirmDialog
                show={!!deleting}
                onClose={() => setDeleting(null)}
                onConfirm={destroy}
                processing={processing}
                title="Delete menu link?"
                message={`"${deleting?.label}" will be removed from the website menu.`}
            />
        </AdminLayout>
    );
}

function NavItemForm({ item, pages, nextSortOrder, onDone }) {
    const { data, setData, post, put, processing, errors } = useForm({
        label: item?.label ?? '',
        url: item?.url ?? '',
        open_in_new_tab: item?.open_in_new_tab ?? false,
        sort_order: item?.sort_order ?? nextSortOrder,
        is_active: item?.is_active ?? true,
    });

    const isKnownPage = pages.some((page) => page.value === data.url);

    const pickPage = (url) => {
        const page = pages.find((option) => option.value === url);
        setData((values) => ({ ...values, url, label: values.label || page?.label.replace(/\s*\(.*\)$/, '') || '' }));
    };

    const submit = (e) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };

        if (item) {
            put(`/admin/navbar/${item.id}`, options);
        } else {
            post('/admin/navbar', options);
        }
    };

    return (
        <form onSubmit={submit} className="p-6">
            <h3 className="text-base font-semibold text-slate-900">{item ? 'Edit menu link' : 'Add menu link'}</h3>

            <div className="mt-5 grid gap-5">
                <SelectInput
                    label="Website page"
                    value={isKnownPage ? data.url : ''}
                    onChange={(e) => pickPage(e.target.value)}
                    options={pages}
                    placeholder="Custom link (type below)"
                    hint="Pick a page, or type any link below."
                />
                <TextInput
                    label="Link"
                    value={data.url}
                    onChange={(e) => setData('url', e.target.value)}
                    error={errors.url}
                    placeholder="/about or https://example.com"
                    required
                />
                <TextInput label="Label" value={data.label} onChange={(e) => setData('label', e.target.value)} error={errors.label} maxLength={60} required />
                <TextInput
                    label="Display order"
                    type="number"
                    min="0"
                    value={data.sort_order}
                    onChange={(e) => setData('sort_order', e.target.value)}
                    error={errors.sort_order}
                    hint="Lower numbers are shown first."
                />
                <Toggle
                    label="Open in a new tab"
                    description="Useful for links to other websites."
                    checked={data.open_in_new_tab}
                    onChange={(value) => setData('open_in_new_tab', value)}
                    error={errors.open_in_new_tab}
                />
                <Toggle
                    label="Visible"
                    description="Show this link in the website menu."
                    checked={data.is_active}
                    onChange={(value) => setData('is_active', value)}
                    error={errors.is_active}
                />
            </div>

            <div className="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button variant="secondary" onClick={onDone} disabled={processing}>
                    Cancel
                </Button>
                <Button type="submit" loading={processing}>
                    {item ? 'Save changes' : 'Add link'}
                </Button>
            </div>
        </form>
    );
}

function HeaderButtonCard({ button }) {
    const { data, setData, put, processing, errors } = useForm(button);

    const submit = (e) => {
        e.preventDefault();
        put('/admin/navbar/button', { preserveScroll: true });
    };

    return (
        <Card>
            <CardHeader title="Header button" description="The highlighted button on the right side of the menu." />
            <form onSubmit={submit}>
                <CardBody className="grid gap-5 sm:grid-cols-2">
                    <div className="sm:col-span-2">
                        <Toggle
                            label="Show button"
                            checked={data.header_button_enabled}
                            onChange={(value) => setData('header_button_enabled', value)}
                            error={errors.header_button_enabled}
                        />
                    </div>
                    <TextInput
                        label="Button text"
                        value={data.header_button_label}
                        onChange={(e) => setData('header_button_label', e.target.value)}
                        error={errors.header_button_label}
                        maxLength={40}
                        required
                    />
                    <TextInput
                        label="Button link"
                        value={data.header_button_url}
                        onChange={(e) => setData('header_button_url', e.target.value)}
                        error={errors.header_button_url}
                        placeholder="/book-consultation"
                        required
                    />
                    <div className="flex justify-end sm:col-span-2">
                        <Button type="submit" loading={processing}>
                            Save button
                        </Button>
                    </div>
                </CardBody>
            </form>
        </Card>
    );
}
