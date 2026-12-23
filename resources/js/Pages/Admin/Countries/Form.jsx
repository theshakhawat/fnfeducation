import { useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { FeaturedFields } from '@/Components/HomepageFeature';
import { ImageInput, TextArea, TextInput, Toggle } from '@/Components/Form';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';

export default function CountryForm({ country, featuredCount, maxFeatured }) {
    const editing = !!country;

    const { data, setData, post, processing, errors, transform } = useForm({
        name: country?.name ?? '',
        slug: country?.slug ?? '',
        code: country?.code ?? '',
        description: country?.description ?? '',
        is_active: country?.is_active ?? true,
        is_featured: country?.is_featured ?? false,
        featured_order: country?.featured_order ?? '',
        flag: null,
        cover_image: null,
    });

    const submit = (e) => {
        e.preventDefault();
        // Files require multipart POST; spoof PUT for updates.
        transform((values) => (editing ? { ...values, _method: 'put' } : values));
        post(editing ? `/admin/countries/${country.id}` : '/admin/countries', { forceFormData: true, preserveScroll: true });
    };

    const title = editing ? 'Edit country' : 'Add country';

    return (
        <AdminLayout title={title}>
            <PageHeader
                title={title}
                actions={
                    <Button href="/admin/countries" variant="secondary">
                        <ArrowLeft className="h-4 w-4" /> Back
                    </Button>
                }
            />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader title="Details" />
                    <CardBody className="grid gap-5 sm:grid-cols-2">
                        <TextInput label="Name" value={data.name} onChange={(e) => setData('name', e.target.value)} error={errors.name} required />
                        <TextInput
                            label="Code"
                            value={data.code}
                            onChange={(e) => setData('code', e.target.value)}
                            error={errors.code}
                            maxLength={3}
                            placeholder="e.g. GB"
                        />
                        <TextInput
                            label="Slug"
                            value={data.slug}
                            onChange={(e) => setData('slug', e.target.value)}
                            error={errors.slug}
                            hint="Leave empty to generate from the name."
                            className="sm:col-span-2"
                        />
                        <TextArea
                            label="Description"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            error={errors.description}
                            rows={6}
                            className="sm:col-span-2"
                        />
                    </CardBody>
                </Card>

                <div className="space-y-6">
                    <Card>
                        <CardHeader title="Media & visibility" />
                        <CardBody className="space-y-5">
                            <ImageInput
                                label="Flag"
                                value={data.flag}
                                currentUrl={country?.flag_url}
                                onChange={(file) => setData('flag', file)}
                                error={errors.flag}
                                aspect="aspect-[3/2]"
                            />
                            <ImageInput
                                label="Cover image"
                                value={data.cover_image}
                                currentUrl={country?.cover_image_url}
                                onChange={(file) => setData('cover_image', file)}
                                error={errors.cover_image}
                            />
                            <Toggle
                                label="Active"
                                description="Visible on the website."
                                checked={data.is_active}
                                onChange={(value) => setData('is_active', value)}
                                error={errors.is_active}
                            />
                            <FeaturedFields
                                data={data}
                                setData={setData}
                                errors={errors}
                                wasFeatured={country?.is_featured}
                                featuredCount={featuredCount}
                                maxFeatured={maxFeatured}
                                sectionName="Study destinations"
                            />
                        </CardBody>
                    </Card>
                    <Button type="submit" size="lg" className="w-full" loading={processing}>
                        {editing ? 'Save changes' : 'Create country'}
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}
