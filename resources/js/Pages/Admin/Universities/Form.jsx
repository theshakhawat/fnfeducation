import { useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { ImageInput, SelectInput, TextArea, TextInput, Toggle } from '@/Components/Form';
import { FeaturedFields } from '@/Components/HomepageFeature';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';

export default function UniversityForm({ university, countries, featuredCount, maxFeatured }) {
    const editing = !!university;

    const { data, setData, post, processing, errors, transform } = useForm({
        country_id: university?.country_id ? String(university.country_id) : '',
        name: university?.name ?? '',
        slug: university?.slug ?? '',
        city: university?.city ?? '',
        world_ranking: university?.world_ranking ?? '',
        website: university?.website ?? '',
        description: university?.description ?? '',
        is_active: university?.is_active ?? true,
        is_featured: university?.is_featured ?? false,
        featured_order: university?.featured_order ?? '',
        logo: null,
        cover_image: null,
    });

    const submit = (e) => {
        e.preventDefault();
        transform((values) => (editing ? { ...values, _method: 'put' } : values));
        post(editing ? `/admin/universities/${university.id}` : '/admin/universities', { forceFormData: true, preserveScroll: true });
    };

    const title = editing ? 'Edit university' : 'Add university';

    return (
        <AdminLayout title={title}>
            <PageHeader
                title={title}
                actions={
                    <Button href="/admin/universities" variant="secondary">
                        <ArrowLeft className="h-4 w-4" /> Back
                    </Button>
                }
            />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader title="Details" />
                    <CardBody className="grid gap-5 sm:grid-cols-2">
                        <TextInput
                            label="Name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            error={errors.name}
                            required
                            className="sm:col-span-2"
                        />
                        <SelectInput
                            label="Country"
                            value={data.country_id}
                            onChange={(e) => setData('country_id', e.target.value)}
                            options={countries.map((c) => ({ value: String(c.id), label: c.name }))}
                            placeholder="Select a country"
                            error={errors.country_id}
                            required
                        />
                        <TextInput label="City" value={data.city} onChange={(e) => setData('city', e.target.value)} error={errors.city} />
                        <TextInput
                            label="World ranking"
                            type="number"
                            min="1"
                            value={data.world_ranking}
                            onChange={(e) => setData('world_ranking', e.target.value)}
                            error={errors.world_ranking}
                        />
                        <TextInput
                            label="Website"
                            type="url"
                            value={data.website}
                            onChange={(e) => setData('website', e.target.value)}
                            error={errors.website}
                            placeholder="https://"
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
                                label="Logo"
                                value={data.logo}
                                currentUrl={university?.logo_url}
                                onChange={(file) => setData('logo', file)}
                                error={errors.logo}
                                aspect="aspect-square max-w-40"
                            />
                            <ImageInput
                                label="Cover image"
                                value={data.cover_image}
                                currentUrl={university?.cover_image_url}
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
                                wasFeatured={university?.is_featured}
                                featuredCount={featuredCount}
                                maxFeatured={maxFeatured}
                                sectionName="Partner universities"
                            />
                        </CardBody>
                    </Card>
                    <Button type="submit" size="lg" className="w-full" loading={processing}>
                        {editing ? 'Save changes' : 'Create university'}
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}
