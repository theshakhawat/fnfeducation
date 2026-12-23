import { useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { ImageInput, InputError, Label, TextArea, TextInput, Toggle } from '@/Components/Form';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';
import { ServiceIcon } from '@/lib/serviceIcons';
import { cn } from '@/lib/utils';

export default function ServiceForm({ service, icons, nextSortOrder }) {
    const editing = !!service;

    const { data, setData, post, processing, errors, transform } = useForm({
        title: service?.title ?? '',
        slug: service?.slug ?? '',
        icon: service?.icon ?? icons[0],
        short_description: service?.short_description ?? '',
        description: service?.description ?? '',
        sort_order: service?.sort_order ?? nextSortOrder,
        is_active: service?.is_active ?? true,
        image: null,
    });

    const submit = (e) => {
        e.preventDefault();
        transform((values) => (editing ? { ...values, _method: 'put' } : values));
        post(editing ? `/admin/services/${service.id}` : '/admin/services', { forceFormData: true, preserveScroll: true });
    };

    const title = editing ? 'Edit service' : 'Add service';

    return (
        <AdminLayout title={title}>
            <PageHeader
                title={title}
                actions={
                    <Button href="/admin/services" variant="secondary">
                        <ArrowLeft className="h-4 w-4" /> Back
                    </Button>
                }
            />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader title="Details" />
                    <CardBody className="grid gap-5">
                        <TextInput label="Title" value={data.title} onChange={(e) => setData('title', e.target.value)} error={errors.title} required />
                        <TextArea
                            label="Short description"
                            value={data.short_description}
                            onChange={(e) => setData('short_description', e.target.value)}
                            error={errors.short_description}
                            rows={2}
                            maxLength={300}
                            hint={`Shown on service cards (${data.short_description.length}/300).`}
                            required
                        />
                        <TextArea
                            label="Full description"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            error={errors.description}
                            rows={8}
                            hint="Shown on the Our Services page. Leave a blank line between paragraphs."
                        />
                        <div>
                            <Label required>Icon</Label>
                            <div className="grid grid-cols-5 gap-2 sm:grid-cols-7">
                                {icons.map((icon) => (
                                    <button
                                        key={icon}
                                        type="button"
                                        title={icon}
                                        aria-label={icon}
                                        aria-pressed={data.icon === icon}
                                        onClick={() => setData('icon', icon)}
                                        className={cn(
                                            'flex aspect-square items-center justify-center rounded-lg border transition',
                                            data.icon === icon
                                                ? 'border-brand-600 bg-brand-600 text-white shadow-sm'
                                                : 'border-slate-200 bg-white text-brand-600 hover:border-brand-300 hover:bg-brand-50',
                                        )}
                                    >
                                        <ServiceIcon name={icon} className="h-5 w-5" />
                                    </button>
                                ))}
                            </div>
                            <InputError message={errors.icon} />
                        </div>
                        <TextInput
                            label="Slug"
                            value={data.slug}
                            onChange={(e) => setData('slug', e.target.value)}
                            error={errors.slug}
                            hint="Leave empty to generate from the title."
                        />
                    </CardBody>
                </Card>

                <div className="space-y-6">
                    <Card>
                        <CardHeader title="Display" />
                        <CardBody className="space-y-5">
                            <ImageInput
                                label="Image (optional)"
                                value={data.image}
                                currentUrl={service?.image_url}
                                onChange={(file) => setData('image', file)}
                                error={errors.image}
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
                                label="Active"
                                description="Visible on the website."
                                checked={data.is_active}
                                onChange={(value) => setData('is_active', value)}
                                error={errors.is_active}
                            />
                        </CardBody>
                    </Card>
                    <Button type="submit" size="lg" className="w-full" loading={processing}>
                        {editing ? 'Save changes' : 'Create service'}
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}
