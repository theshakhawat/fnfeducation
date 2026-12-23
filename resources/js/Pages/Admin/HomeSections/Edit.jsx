import { Link, useForm } from '@inertiajs/react';
import Badge from '@/Components/Badge';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { TextArea, TextInput, Toggle } from '@/Components/Form';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';

/** Where each section's items come from, so admins know what controls them. */
const sources = {
    services: { text: 'Active services, in their display order.', href: '/admin/services', link: 'Manage services' },
    courses: { text: 'Shows the courses switched on for the homepage.', href: '/admin/courses?status=featured', link: 'Choose which ones' },
    stories: { text: 'Shows the stories switched on for the homepage.', href: '/admin/success-stories?status=featured', link: 'Choose which ones' },
    journey: { text: 'The "how it works" steps.', href: '/admin/page-blocks#journey', link: 'Edit the steps' },
    why_us: { text: 'Reasons to choose FNF Education, with a photo.', href: '/admin/page-blocks#why-us', link: 'Edit this block' },
    cta: { text: 'The red "Book a free consultation" banner near the bottom.', href: '/admin/page-blocks#cta', link: 'Edit this banner' },
    stats: { text: 'Live counts of destinations, universities, courses and stories under the banner.' },
};

export default function HomeSectionsEdit({ sections, featured }) {
    const { data, setData, put, processing, errors } = useForm({
        sections: Object.fromEntries(
            Object.entries(sections).map(([key, section]) => [key, Object.fromEntries(Object.entries(section).filter(([field]) => !['label', 'max_limit'].includes(field)))]),
        ),
    });

    const update = (key, field, value) => setData('sections', { ...data.sections, [key]: { ...data.sections[key], [field]: value } });
    const error = (key, field) => errors[`sections.${key}.${field}`];

    const submit = (e) => {
        e.preventDefault();
        put('/admin/home-sections', { preserveScroll: true });
    };

    return (
        <AdminLayout title="Homepage Sections">
            <PageHeader title="Homepage Sections" description="Turn each homepage section on or off and change its heading. Sections are listed top to bottom." />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-4 lg:col-span-2">
                    {Object.entries(sections).map(([key, section]) => {
                        const values = data.sections[key];
                        const source = sources[key];
                        const pick = featured[key];

                        return (
                            <Card key={key} className={values.enabled ? '' : 'bg-slate-50'}>
                                <CardHeader
                                    title={section.label}
                                    action={values.enabled ? <Badge tone="green">Shown</Badge> : <Badge tone="gray">Hidden</Badge>}
                                />
                                <CardBody className="grid gap-5">
                                    <Toggle label="Show this section" checked={values.enabled} onChange={(value) => update(key, 'enabled', value)} />

                                    {pick && (
                                        <p className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-600">
                                            Shows the {key === 'destinations' ? 'countries' : 'universities'} switched on for the homepage ({pick.count} of {pick.max} used).
                                            <Link href={pick.href} className="font-medium text-brand-700 hover:underline">
                                                Choose which ones
                                            </Link>
                                        </p>
                                    )}
                                    {source && (
                                        <p className="text-sm text-slate-600">
                                            {source.text}{' '}
                                            {source.href && (
                                                <Link href={source.href} className="font-medium text-brand-700 hover:underline">
                                                    {source.link}
                                                </Link>
                                            )}
                                        </p>
                                    )}

                                    {values.enabled && 'title' in values && (
                                        <div className="grid gap-5 sm:grid-cols-2">
                                            <TextInput
                                                label="Small heading"
                                                value={values.eyebrow ?? ''}
                                                onChange={(e) => update(key, 'eyebrow', e.target.value)}
                                                error={error(key, 'eyebrow')}
                                                maxLength={60}
                                            />
                                            <TextInput
                                                label="Title"
                                                value={values.title ?? ''}
                                                onChange={(e) => update(key, 'title', e.target.value)}
                                                error={error(key, 'title')}
                                                maxLength={120}
                                                required
                                            />
                                            <TextArea
                                                label="Description"
                                                value={values.text ?? ''}
                                                onChange={(e) => update(key, 'text', e.target.value)}
                                                error={error(key, 'text')}
                                                rows={2}
                                                maxLength={300}
                                                className="sm:col-span-2"
                                            />
                                        </div>
                                    )}

                                    {values.enabled && 'limit' in values && (
                                        <TextInput
                                            label="How many to show"
                                            type="number"
                                            min="1"
                                            max={section.max_limit}
                                            value={values.limit}
                                            onChange={(e) => update(key, 'limit', e.target.value)}
                                            error={error(key, 'limit')}
                                            hint={`Between 1 and ${section.max_limit}.`}
                                            className="sm:max-w-48"
                                        />
                                    )}
                                </CardBody>
                            </Card>
                        );
                    })}
                </div>

                <div>
                    <Button type="submit" size="lg" className="w-full lg:sticky lg:top-24" loading={processing}>
                        Save sections
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}
