import { useEffect, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { BarChart3, Globe, RotateCcw } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { ImageInput, TextArea, TextInput, Toggle } from '@/Components/Form';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';
import { cn } from '@/lib/utils';

const imageFields = ['logo', 'favicon', 'og_image'];

/** Object URL for a newly chosen file, released when it changes. */
function useFilePreview(file) {
    const [url, setUrl] = useState(null);

    useEffect(() => {
        if (!(file instanceof File)) {
            setUrl(null);
            return undefined;
        }
        const objectUrl = URL.createObjectURL(file);
        setUrl(objectUrl);
        return () => URL.revokeObjectURL(objectUrl);
    }, [file]);

    return url;
}

export default function GeneralSettingsEdit({ settings, separators }) {
    const { data, setData, post, processing, errors, transform } = useForm({
        site_name: settings.site_name ?? '',
        site_tagline: settings.site_tagline ?? '',
        logo: null,
        remove_logo: false,
        logo_show_name: settings.logo_show_name,
        favicon: null,
        remove_favicon: false,
        title_separator: settings.title_separator ?? '|',
        meta_description: settings.meta_description ?? '',
        meta_keywords: settings.meta_keywords ?? '',
        og_image: null,
        remove_og_image: false,
        google_analytics_id: settings.google_analytics_id ?? '',
    });

    const previews = {
        logo: useFilePreview(data.logo),
        favicon: useFilePreview(data.favicon),
        og_image: useFilePreview(data.og_image),
    };

    /** What the image will be after saving: the new file, the default (when reset), or the saved one. */
    const imageUrl = (key) => previews[key] || (data[`remove_${key}`] ? settings[`${key}_default_url`] : settings[`${key}_url`]);
    const isCustom = (key) => Boolean(settings[key]) && !data[`remove_${key}`];

    const submit = (e) => {
        e.preventDefault();
        transform((values) => ({ ...values, _method: 'put' }));
        post('/admin/general-settings', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setData((values) => Object.assign({ ...values }, ...imageFields.map((key) => ({ [key]: null, [`remove_${key}`]: false })))),
        });
    };

    const chooseFile = (key) => (file) => setData((values) => ({ ...values, [key]: file, [`remove_${key}`]: false }));

    const resetButton = (key) =>
        (isCustom(key) || data[`remove_${key}`]) && (
            <button
                type="button"
                onClick={() => setData((values) => ({ ...values, [key]: null, [`remove_${key}`]: !values[`remove_${key}`] }))}
                className="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-brand-700"
            >
                <RotateCcw className="h-3.5 w-3.5" />
                {data[`remove_${key}`] ? 'Keep the uploaded image' : 'Use the default image'}
            </button>
        );

    const pageTitle = `About Us ${data.title_separator} ${data.site_name || 'Website name'}`;
    const description = data.meta_description || 'Add a description so search engines and link previews show it.';

    return (
        <AdminLayout title="General Settings">
            <PageHeader title="General Settings" description="Website name, logo, favicon, browser title and search engine settings." />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader title="Branding" description="Shown in the website header and footer, the admin panel and emails." />
                        <CardBody className="grid gap-5 sm:grid-cols-2">
                            <TextInput
                                label="Website name"
                                value={data.site_name}
                                onChange={(e) => setData('site_name', e.target.value)}
                                error={errors.site_name}
                                maxLength={60}
                                required
                            />
                            <TextInput
                                label="Tagline"
                                value={data.site_tagline}
                                onChange={(e) => setData('site_tagline', e.target.value)}
                                error={errors.site_tagline}
                                placeholder="Study Abroad Experts"
                                hint="The small line under the name. Leave empty to hide it."
                                maxLength={60}
                            />
                            <div>
                                <ImageInput
                                    label="Logo"
                                    value={data.logo}
                                    currentUrl={imageUrl('logo')}
                                    onChange={chooseFile('logo')}
                                    error={errors.logo}
                                    aspect="aspect-[3/2]"
                                    hint="PNG with a transparent background works best. JPG, PNG or WEBP, max 2MB."
                                />
                                {resetButton('logo')}
                            </div>
                            <div className="space-y-4">
                                <Toggle
                                    label="Show the name next to the logo"
                                    description="Turn off when your logo image already contains the name."
                                    checked={data.logo_show_name}
                                    onChange={(value) => setData('logo_show_name', value)}
                                    error={errors.logo_show_name}
                                />
                                <div>
                                    <p className="mb-1.5 text-xs font-medium text-slate-500">Preview</p>
                                    <div className="flex items-center gap-2.5 rounded-lg border border-slate-200 bg-white p-4">
                                        <img
                                            src={imageUrl('logo')}
                                            alt=""
                                            className={cn('h-10 shrink-0 object-contain', data.logo_show_name ? 'w-10' : 'w-auto max-w-48')}
                                        />
                                        {data.logo_show_name && (
                                            <span className="min-w-0 leading-tight">
                                                <span className="block truncate text-base font-bold tracking-tight text-slate-900">
                                                    {data.site_name || 'Website name'}
                                                </span>
                                                {data.site_tagline && (
                                                    <span className="block truncate text-[11px] font-medium text-red-600">{data.site_tagline}</span>
                                                )}
                                            </span>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Browser tab" description="The small icon and the title shown in the browser tab and bookmarks." />
                        <CardBody className="grid gap-5 sm:grid-cols-2">
                            <div>
                                <ImageInput
                                    label="Favicon"
                                    value={data.favicon}
                                    currentUrl={imageUrl('favicon')}
                                    onChange={chooseFile('favicon')}
                                    error={errors.favicon}
                                    aspect="aspect-square max-w-32"
                                    accept="image/png,image/x-icon,image/vnd.microsoft.icon,.ico,image/jpeg,image/webp"
                                    hint="A square image, at least 64×64 (512×512 is ideal). PNG, ICO, JPG or WEBP, max 512KB."
                                />
                                {resetButton('favicon')}
                            </div>
                            <div className="space-y-4">
                                <div>
                                    <p className="mb-1.5 text-sm font-medium text-slate-700">Title separator</p>
                                    <div className="flex flex-wrap gap-2" role="radiogroup" aria-label="Title separator">
                                        {separators.map((separator) => (
                                            <button
                                                key={separator}
                                                type="button"
                                                role="radio"
                                                aria-checked={data.title_separator === separator}
                                                onClick={() => setData('title_separator', separator)}
                                                className={cn(
                                                    'h-10 w-10 rounded-lg border text-base font-semibold transition',
                                                    data.title_separator === separator
                                                        ? 'border-brand-600 bg-brand-600 text-white'
                                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-brand-50',
                                                )}
                                            >
                                                {separator}
                                            </button>
                                        ))}
                                    </div>
                                </div>
                                <div>
                                    <p className="mb-1.5 text-xs font-medium text-slate-500">Preview</p>
                                    <div className="rounded-t-lg bg-slate-200 px-2 pt-2">
                                        <div className="flex max-w-full items-center gap-2 rounded-t-md bg-white px-3 py-2 text-xs text-slate-700">
                                            <img src={imageUrl('favicon')} alt="" className="h-4 w-4 shrink-0 object-contain" />
                                            <span className="truncate">{pageTitle}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader
                            title="Search engines & link previews"
                            description="Used by Google and when a link is shared on Facebook, WhatsApp, LinkedIn or X."
                        />
                        <CardBody className="space-y-5">
                            <TextArea
                                label="Meta description"
                                value={data.meta_description}
                                onChange={(e) => setData('meta_description', e.target.value)}
                                error={errors.meta_description}
                                rows={3}
                                maxLength={300}
                                hint={`${data.meta_description.length}/300 — about 150–160 characters shows best on Google. Pages with their own description use that instead.`}
                            />
                            <TextInput
                                label="Meta keywords"
                                value={data.meta_keywords}
                                onChange={(e) => setData('meta_keywords', e.target.value)}
                                error={errors.meta_keywords}
                                placeholder="study abroad, student visa, scholarships"
                                hint="Separate with commas."
                            />
                            <div className="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <ImageInput
                                        label="Social share image"
                                        value={data.og_image}
                                        currentUrl={imageUrl('og_image')}
                                        onChange={chooseFile('og_image')}
                                        error={errors.og_image}
                                        aspect="aspect-[1200/630]"
                                        hint="Shown when a link is shared. 1200×630 is ideal. JPG, PNG or WEBP, max 4MB."
                                    />
                                    {resetButton('og_image')}
                                </div>
                                <div>
                                    <p className="mb-1.5 text-xs font-medium text-slate-500">Link preview</p>
                                    <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                                        <img src={imageUrl('og_image')} alt="" className="aspect-[1200/630] w-full object-cover" />
                                        <div className="space-y-0.5 bg-slate-50 p-3">
                                            <p className="flex items-center gap-1 text-[11px] text-slate-500 uppercase">
                                                <Globe className="h-3 w-3" /> {window.location.host}
                                            </p>
                                            <p className="truncate text-sm font-semibold text-slate-800">{data.site_name || 'Website name'}</p>
                                            <p className="line-clamp-2 text-xs text-slate-500">{description}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardBody>
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card>
                        <CardHeader title="Google Analytics" description="Optional. Count visitors with Google Analytics 4." />
                        <CardBody className="space-y-3">
                            <TextInput
                                label="Measurement ID"
                                value={data.google_analytics_id}
                                onChange={(e) => setData('google_analytics_id', e.target.value)}
                                error={errors.google_analytics_id}
                                placeholder="G-XXXXXXXXXX"
                                icon={BarChart3}
                            />
                            <p className="text-xs text-slate-500">
                                Find it in Google Analytics → Admin → Data streams. The tracking code only runs on the live website, not while developing.
                            </p>
                        </CardBody>
                    </Card>

                    <div className="sticky bottom-0 z-10 rounded-xl border border-slate-200 bg-white/95 p-3 shadow-sm backdrop-blur lg:top-24 lg:bottom-auto">
                        <Button type="submit" size="lg" loading={processing} className="w-full">
                            Save general settings
                        </Button>
                    </div>
                </div>
            </form>
        </AdminLayout>
    );
}
