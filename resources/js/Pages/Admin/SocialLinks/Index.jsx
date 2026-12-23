import { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { ExternalLink, Pencil, Plus, Share2, Trash2 } from 'lucide-react';
import { ActiveBadge } from '@/Components/Badge';
import Button from '@/Components/Button';
import Card from '@/Components/Card';
import EmptyState from '@/Components/EmptyState';
import { SelectInput, TextInput, Toggle } from '@/Components/Form';
import Modal, { ConfirmDialog } from '@/Components/Modal';
import PageHeader from '@/Components/PageHeader';
import { SocialGlyph } from '@/Components/Site/SocialIcons';
import { Table, TBody, Td, Th, THead, Tr } from '@/Components/Table';
import AdminLayout from '@/Layouts/AdminLayout';

export default function SocialLinksIndex({ links, platforms, nextSortOrder }) {
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);
    const [processing, setProcessing] = useState(false);

    const labelFor = (value) => platforms.find((platform) => platform.value === value)?.label ?? value;

    const destroy = () => {
        router.delete(`/admin/social-links/${deleting.id}`, {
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
            <Plus className="h-4 w-4" /> Add social link
        </Button>
    );

    return (
        <AdminLayout title="Social Links">
            <PageHeader title="Social Links" description="Social media profiles shown in the website footer." actions={addButton()} />

            <Card>
                {links.length ? (
                    <Table>
                        <THead>
                            <Th>Order</Th>
                            <Th>Platform</Th>
                            <Th>Link</Th>
                            <Th>Status</Th>
                            <Th className="text-right">Actions</Th>
                        </THead>
                        <TBody>
                            {links.map((link) => (
                                <Tr key={link.id}>
                                    <Td className="w-20 text-slate-500 tabular-nums">{link.sort_order}</Td>
                                    <Td>
                                        <div className="flex items-center gap-3">
                                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                                <SocialGlyph platform={link.platform} />
                                            </span>
                                            <span className="font-medium whitespace-nowrap text-slate-800">{labelFor(link.platform)}</span>
                                        </div>
                                    </Td>
                                    <Td>
                                        <a
                                            href={link.url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="inline-flex max-w-xs items-center gap-1 text-sm text-slate-600 hover:text-brand-700"
                                        >
                                            <span className="truncate">{link.url}</span>
                                            <ExternalLink className="h-3.5 w-3.5 shrink-0" />
                                        </a>
                                    </Td>
                                    <Td>
                                        <ActiveBadge active={link.is_active} activeLabel="Visible" inactiveLabel="Hidden" />
                                    </Td>
                                    <Td>
                                        <div className="flex justify-end gap-1">
                                            <Button variant="ghost" size="icon" onClick={() => setEditing(link)} aria-label="Edit">
                                                <Pencil className="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                className="hover:bg-red-50! hover:text-red-600!"
                                                onClick={() => setDeleting(link)}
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
                        icon={Share2}
                        title="No social links yet"
                        description="Add your Facebook page, YouTube channel and other profiles."
                        action={addButton('sm')}
                    />
                )}
            </Card>

            <Modal show={!!editing} onClose={() => setEditing(null)} maxWidth="max-w-lg">
                {editing && (
                    <SocialLinkForm
                        key={editing.id ?? 'new'}
                        link={editing.id ? editing : null}
                        platforms={platforms}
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
                title="Delete social link?"
                message={`The ${labelFor(deleting?.platform)} link will be removed from the website.`}
            />
        </AdminLayout>
    );
}

function SocialLinkForm({ link, platforms, nextSortOrder, onDone }) {
    const { data, setData, post, put, processing, errors } = useForm({
        platform: link?.platform ?? platforms[0].value,
        url: link?.url ?? '',
        sort_order: link?.sort_order ?? nextSortOrder,
        is_active: link?.is_active ?? true,
    });

    const submit = (e) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };

        if (link) {
            put(`/admin/social-links/${link.id}`, options);
        } else {
            post('/admin/social-links', options);
        }
    };

    return (
        <form onSubmit={submit} className="p-6">
            <h3 className="text-base font-semibold text-slate-900">{link ? 'Edit social link' : 'Add social link'}</h3>

            <div className="mt-5 grid gap-5">
                <div className="flex items-end gap-3">
                    <span className="mb-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                        <SocialGlyph platform={data.platform} className="h-5 w-5" />
                    </span>
                    <SelectInput
                        label="Platform"
                        className="flex-1"
                        value={data.platform}
                        onChange={(e) => setData('platform', e.target.value)}
                        options={platforms}
                        error={errors.platform}
                        required
                    />
                </div>
                <TextInput
                    label="Profile link"
                    type="url"
                    inputMode="url"
                    placeholder="https://www.facebook.com/your-page"
                    value={data.url}
                    onChange={(e) => setData('url', e.target.value)}
                    error={errors.url}
                    hint={
                        data.platform === 'whatsapp' ? 'Use a wa.me link, e.g. https://wa.me/8801700000000 (880 + your number without the first 0)' : undefined
                    }
                    required
                />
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
                    label="Visible"
                    description="Show this icon in the website footer."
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
                    {link ? 'Save changes' : 'Add link'}
                </Button>
            </div>
        </form>
    );
}
