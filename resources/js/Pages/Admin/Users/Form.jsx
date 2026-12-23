import { useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { PhoneInput, TextInput, Toggle } from '@/Components/Form';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate } from '@/lib/utils';

export default function UserForm({ user, isSelf }) {
    const editing = !!user;

    const { data, setData, post, put, processing, errors } = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        phone: user?.phone ?? '',
        password: '',
        password_confirmation: '',
        is_active: user?.is_active ?? true,
    });

    const submit = (e) => {
        e.preventDefault();
        if (editing) {
            put(`/admin/users/${user.id}`, { preserveScroll: true });
        } else {
            post('/admin/users', { preserveScroll: true });
        }
    };

    const title = editing ? 'Edit admin' : 'Add admin';

    return (
        <AdminLayout title={title}>
            <PageHeader
                title={title}
                description={editing ? `Added on ${formatDate(user.created_at)}` : 'The new admin can sign in and manage the whole website.'}
                actions={
                    <Button href="/admin/users" variant="secondary">
                        <ArrowLeft className="h-4 w-4" /> Back
                    </Button>
                }
            />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader title="Profile" />
                        <CardBody className="grid gap-5 sm:grid-cols-2">
                            <TextInput
                                label="Full name"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                error={errors.name}
                                required
                                className="sm:col-span-2"
                            />
                            <TextInput
                                label="Email"
                                type="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                error={errors.email}
                                autoComplete="off"
                                required
                            />
                            <PhoneInput label="Phone" value={data.phone} onChange={(phone) => setData('phone', phone)} error={errors.phone} />
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Password" description={editing ? 'Leave empty to keep the current password.' : 'At least 8 characters.'} />
                        <CardBody className="grid gap-5 sm:grid-cols-2">
                            <TextInput
                                label={editing ? 'New password' : 'Password'}
                                type="password"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                error={errors.password}
                                autoComplete="new-password"
                                required={!editing}
                            />
                            <TextInput
                                label="Confirm password"
                                type="password"
                                value={data.password_confirmation}
                                onChange={(e) => setData('password_confirmation', e.target.value)}
                                error={errors.password_confirmation}
                                autoComplete="new-password"
                                required={!editing}
                            />
                        </CardBody>
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card>
                        <CardHeader title="Access" description={isSelf ? 'You cannot deactivate your own account.' : undefined} />
                        <CardBody>
                            <Toggle
                                label="Active"
                                description="Inactive admins cannot sign in."
                                checked={data.is_active}
                                onChange={(value) => setData('is_active', value)}
                                error={errors.is_active}
                                disabled={isSelf}
                            />
                        </CardBody>
                    </Card>
                    <Button type="submit" size="lg" className="w-full" loading={processing}>
                        {editing ? 'Save changes' : 'Create admin'}
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}
