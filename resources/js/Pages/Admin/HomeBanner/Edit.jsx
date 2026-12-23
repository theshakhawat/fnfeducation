import { useEffect, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { Globe2, Plus, RotateCcw, Search, X } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { Field, ImageInput, TextArea, TextInput, Toggle } from '@/Components/Form';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';

export default function HomeBannerEdit({ banner, defaultImageUrl, maxPopular }) {
    const { data, setData, post, processing, errors, transform } = useForm({
        hero_image: null,
        remove_hero_image: false,
        hero_badge_enabled: banner.hero_badge_enabled,
        hero_badge: banner.hero_badge ?? '',
        hero_title: banner.hero_title ?? '',
        hero_highlight: banner.hero_highlight ?? '',
        hero_subtitle: banner.hero_subtitle ?? '',
        hero_search_enabled: banner.hero_search_enabled,
        hero_search_title: banner.hero_search_title ?? '',
        hero_search_placeholder: banner.hero_search_placeholder ?? '',
        hero_popular_enabled: banner.hero_popular_enabled,
        hero_popular: banner.hero_popular ?? [],
    });
    const [term, setTerm] = useState('');

    const savedImageUrl = data.remove_hero_image ? null : banner.hero_image_url;
    const [uploadPreview, setUploadPreview] = useState(null);
    const previewImage = uploadPreview || savedImageUrl || defaultImageUrl;

    useEffect(() => {
        if (!data.hero_image) {
            setUploadPreview(null);
            return undefined;
        }
        const url = URL.createObjectURL(data.hero_image);
        setUploadPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [data.hero_image]);

    const addTerm = () => {
        const value = term.trim();
        if (!value || data.hero_popular.length >= maxPopular || data.hero_popular.some((t) => t.toLowerCase() === value.toLowerCase())) {
            return;
        }
        setData('hero_popular', [...data.hero_popular, value]);
        setTerm('');
    };

    const removeTerm = (index) => setData('hero_popular', data.hero_popular.filter((_, i) => i !== index));

    const submit = (e) => {
        e.preventDefault();
        transform((values) => ({ ...values, _method: 'put' }));
        post('/admin/home-banner', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setData((values) => ({ ...values, hero_image: null, remove_hero_image: false })),
        });
    };

    const popularError = errors.hero_popular || Object.entries(errors).find(([key]) => key.startsWith('hero_popular.'))?.[1];

    return (
        <AdminLayout title="Homepage Banner">
            <PageHeader title="Homepage Banner" description="The large banner at the top of the homepage, with its course search box." />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <BannerPreview data={data} image={previewImage} />

                    <Card>
                        <CardHeader title="Text" />
                        <CardBody className="grid gap-5">
                            <Toggle
                                label="Show small badge above the title"
                                checked={data.hero_badge_enabled}
                                onChange={(value) => setData('hero_badge_enabled', value)}
                            />
                            {data.hero_badge_enabled && (
                                <TextInput
                                    label="Badge text"
                                    value={data.hero_badge}
                                    onChange={(e) => setData('hero_badge', e.target.value)}
                                    error={errors.hero_badge}
                                    maxLength={120}
                                    hint="{universities}, {countries} and {courses} are replaced with the live numbers."
                                />
                            )}
                            <div className="grid gap-5 sm:grid-cols-2">
                                <TextInput
                                    label="Title"
                                    value={data.hero_title}
                                    onChange={(e) => setData('hero_title', e.target.value)}
                                    error={errors.hero_title}
                                    maxLength={120}
                                    required
                                />
                                <TextInput
                                    label="Highlighted words"
                                    value={data.hero_highlight}
                                    onChange={(e) => setData('hero_highlight', e.target.value)}
                                    error={errors.hero_highlight}
                                    maxLength={60}
                                    hint="Shown in red after the title."
                                />
                            </div>
                            <TextArea
                                label="Description"
                                value={data.hero_subtitle}
                                onChange={(e) => setData('hero_subtitle', e.target.value)}
                                error={errors.hero_subtitle}
                                rows={3}
                                maxLength={300}
                                hint={`${data.hero_subtitle.length}/300`}
                            />
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Course search box" />
                        <CardBody className="grid gap-5">
                            <Toggle
                                label="Show the search box"
                                checked={data.hero_search_enabled}
                                onChange={(value) => setData('hero_search_enabled', value)}
                            />
                            {data.hero_search_enabled && (
                                <>
                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <TextInput
                                            label="Box heading"
                                            value={data.hero_search_title}
                                            onChange={(e) => setData('hero_search_title', e.target.value)}
                                            error={errors.hero_search_title}
                                            maxLength={60}
                                        />
                                        <TextInput
                                            label="Search placeholder"
                                            value={data.hero_search_placeholder}
                                            onChange={(e) => setData('hero_search_placeholder', e.target.value)}
                                            error={errors.hero_search_placeholder}
                                            maxLength={60}
                                        />
                                    </div>
                                    <Toggle
                                        label="Show popular searches"
                                        description="Quick search buttons under the search box."
                                        checked={data.hero_popular_enabled}
                                        onChange={(value) => setData('hero_popular_enabled', value)}
                                    />
                                    {data.hero_popular_enabled && (
                                        <Field
                                            label={`Popular searches (${data.hero_popular.length}/${maxPopular})`}
                                            error={popularError}
                                            hint="Each one searches the courses page for that word."
                                        >
                                            <div className="flex flex-wrap gap-2">
                                                {data.hero_popular.map((item, index) => (
                                                    <span
                                                        key={item}
                                                        className="inline-flex items-center gap-1 rounded-full border border-brand-200 bg-brand-50 py-1 pr-1 pl-3 text-sm text-brand-800"
                                                    >
                                                        {item}
                                                        <button
                                                            type="button"
                                                            onClick={() => removeTerm(index)}
                                                            className="rounded-full p-0.5 hover:bg-brand-100"
                                                            aria-label={`Remove ${item}`}
                                                        >
                                                            <X className="h-3.5 w-3.5" />
                                                        </button>
                                                    </span>
                                                ))}
                                            </div>
                                            {data.hero_popular.length < maxPopular && (
                                                <div className="mt-3 flex gap-2">
                                                    <TextInput
                                                        className="flex-1"
                                                        value={term}
                                                        onChange={(e) => setTerm(e.target.value)}
                                                        onKeyDown={(e) => {
                                                            if (e.key === 'Enter') {
                                                                e.preventDefault();
                                                                addTerm();
                                                            }
                                                        }}
                                                        placeholder="e.g. Nursing"
                                                        maxLength={40}
                                                        aria-label="New popular search"
                                                    />
                                                    <Button variant="secondary" onClick={addTerm} disabled={!term.trim()}>
                                                        <Plus className="h-4 w-4" /> Add
                                                    </Button>
                                                </div>
                                            )}
                                        </Field>
                                    )}
                                </>
                            )}
                        </CardBody>
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card>
                        <CardHeader title="Background image" />
                        <CardBody className="space-y-3">
                            <ImageInput
                                label="Image"
                                value={data.hero_image}
                                currentUrl={savedImageUrl || defaultImageUrl}
                                onChange={(file) => setData((values) => ({ ...values, hero_image: file, remove_hero_image: false }))}
                                error={errors.hero_image}
                                hint="A wide photo works best (at least 1600 × 900). JPG, PNG or WEBP, up to 4 MB."
                            />
                            {banner.hero_image_url && !data.hero_image && (
                                <button
                                    type="button"
                                    onClick={() => setData('remove_hero_image', !data.remove_hero_image)}
                                    className="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-brand-700"
                                >
                                    <RotateCcw className="h-4 w-4" />
                                    {data.remove_hero_image ? 'Keep my uploaded photo' : 'Use the default photo'}
                                </button>
                            )}
                        </CardBody>
                    </Card>
                    <Button type="submit" size="lg" className="w-full" loading={processing}>
                        Save banner
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}

/** A small, approximate preview of the homepage banner. */
function BannerPreview({ data, image }) {
    return (
        <Card className="overflow-hidden">
            <div className="relative isolate overflow-hidden bg-slate-900 px-5 py-7 sm:px-8 sm:py-9">
                <img src={image} alt="" className="absolute inset-0 -z-10 h-full w-full object-cover" />
                <div className="absolute inset-0 -z-10 bg-linear-to-r from-slate-950/95 via-slate-950/80 to-slate-950/30" />
                {data.hero_badge_enabled && data.hero_badge && (
                    <span className="mb-3 inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-white ring-1 ring-white/20">
                        <Globe2 className="h-3 w-3 text-red-400" /> {data.hero_badge.replace(/\{(\w+)\}/g, 'N')}
                    </span>
                )}
                <p className="max-w-md text-2xl leading-tight font-bold text-white">
                    {data.hero_title || 'Title'}
                    {data.hero_highlight && <span className="text-red-500"> {data.hero_highlight}</span>}
                </p>
                {data.hero_subtitle && <p className="mt-2 max-w-md text-xs text-slate-200">{data.hero_subtitle}</p>}
                {data.hero_search_enabled && (
                    <div className="mt-4 max-w-lg rounded-xl bg-white p-3">
                        {data.hero_search_title && <p className="mb-2 text-xs font-bold text-slate-900">{data.hero_search_title}</p>}
                        <div className="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs text-slate-400">
                            <Search className="h-3.5 w-3.5" /> {data.hero_search_placeholder || 'Course or university'}
                        </div>
                        {data.hero_popular_enabled && data.hero_popular.length > 0 && (
                            <div className="mt-2 flex flex-wrap items-center gap-1.5 text-[11px]">
                                <span className="text-slate-500">Popular:</span>
                                {data.hero_popular.map((item) => (
                                    <span key={item} className="rounded-full border border-slate-200 px-2 py-0.5 text-slate-700">
                                        {item}
                                    </span>
                                ))}
                            </div>
                        )}
                    </div>
                )}
            </div>
            <p className="border-t border-slate-100 px-4 py-2 text-xs text-slate-500">Preview — the live banner adjusts to each screen size.</p>
        </Card>
    );
}
