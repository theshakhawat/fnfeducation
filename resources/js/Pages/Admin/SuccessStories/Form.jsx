import { useEffect, useId, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { ArrowLeft, Film, ImagePlus, RotateCcw, Trash2, X } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { Field, fieldClasses, ImageInput, InputError, SelectInput, TextArea, TextInput, Toggle } from '@/Components/Form';
import { FeaturedFields } from '@/Components/HomepageFeature';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';
import { cn } from '@/lib/utils';

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const THIS_YEAR = new Date().getFullYear();
const YEARS = Array.from({ length: 8 }, (_, index) => String(THIS_YEAR + 2 - index));

/** Splits a stored intake such as "September 2025" into its month and year. */
function splitIntake(intake) {
    const match = (intake ?? '').trim().match(/^(.*?)\s*(\d{4})?$/);
    return [match?.[1] ?? '', match?.[2] ?? ''];
}

/** Keeps a previously saved value selectable even when it is not in the list. */
function withCurrent(options, current) {
    return current && !options.includes(current) ? [current, ...options] : options;
}

/** Shows an older free-text value (not linked to the catalog) as the placeholder. */
function selectPlaceholder(savedText, selectedId, fallback) {
    return !selectedId && savedText ? `${savedText} (current)` : fallback;
}

export default function SuccessStoryForm({ story, countries, universities, courses, maxGallery, nextSortOrder, featuredCount, maxFeatured }) {
    const editing = !!story;

    const { data, setData, post, processing, progress, errors, transform } = useForm({
        student_name: story?.student_name ?? '',
        country_id: story?.country_id ? String(story.country_id) : '',
        university_id: story?.university_id ? String(story.university_id) : '',
        course_id: story?.course_id ? String(story.course_id) : '',
        university: story?.university ?? '',
        program: story?.program ?? '',
        intake: story?.intake ?? '',
        headline: story?.headline ?? '',
        story: story?.story ?? '',
        photo: null,
        gallery: [],
        remove_gallery: [],
        video: null,
        remove_video: false,
        video_url: story?.video_url ?? '',
        is_featured: story?.is_featured ?? false,
        featured_order: story?.featured_order ?? '',
        is_active: story?.is_active ?? true,
        sort_order: story?.sort_order ?? nextSortOrder,
    });

    const universityOptions = universities.filter((university) => university.country_id === data.country_id);
    const courseOptions = courses.filter((course) => course.university_id === data.university_id);
    const selectedCourse = courses.find((course) => course.value === data.course_id);

    const [intakeMonth, intakeYear] = splitIntake(data.intake);
    const monthOptions = withCurrent(selectedCourse?.intakes?.length ? selectedCourse.intakes : MONTHS, intakeMonth);
    const yearOptions = withCurrent(YEARS, intakeYear);

    // Each choice clears the choices that depend on it.
    const changeCountry = (countryId) =>
        setData((values) => ({ ...values, country_id: countryId, university_id: '', university: '', course_id: '', program: '' }));

    const changeUniversity = (universityId) =>
        setData((values) => ({
            ...values,
            university_id: universityId,
            university: universities.find((university) => university.value === universityId)?.label ?? '',
            course_id: '',
            program: '',
        }));

    const changeCourse = (courseId) =>
        setData((values) => ({ ...values, course_id: courseId, program: courses.find((course) => course.value === courseId)?.label ?? '' }));

    const changeIntake = (month, year) => setData('intake', [month, year].filter(Boolean).join(' '));

    const existingGallery = story?.gallery_urls ?? [];
    const keptCount = existingGallery.filter((item) => !data.remove_gallery.includes(item.path)).length;
    const remaining = maxGallery - keptCount - data.gallery.length;

    const submit = (e) => {
        e.preventDefault();
        transform((values) => (editing ? { ...values, _method: 'put' } : values));
        post(editing ? `/admin/success-stories/${story.id}` : '/admin/success-stories', { forceFormData: true, preserveScroll: true });
    };

    const toggleRemove = (path) =>
        setData('remove_gallery', data.remove_gallery.includes(path) ? data.remove_gallery.filter((p) => p !== path) : [...data.remove_gallery, path]);

    const addGalleryFiles = (files) => setData('gallery', [...data.gallery, ...Array.from(files)].slice(0, Math.max(0, maxGallery - keptCount)));

    const galleryError = errors.gallery || Object.entries(errors).find(([key]) => key.startsWith('gallery.'))?.[1];
    const title = editing ? 'Edit success story' : 'Add success story';

    return (
        <AdminLayout title={title}>
            <PageHeader
                title={title}
                actions={
                    <Button href="/admin/success-stories" variant="secondary">
                        <ArrowLeft className="h-4 w-4" /> Back
                    </Button>
                }
            />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader title="Student" />
                        <CardBody className="grid gap-5 sm:grid-cols-2">
                            <TextInput
                                label="Student name"
                                value={data.student_name}
                                onChange={(e) => setData('student_name', e.target.value)}
                                error={errors.student_name}
                                required
                            />
                            <SelectInput
                                label="Country"
                                value={data.country_id}
                                onChange={(e) => changeCountry(e.target.value)}
                                options={countries}
                                placeholder="Select a country"
                                error={errors.country_id}
                            />
                            <SelectInput
                                label="University"
                                value={data.university_id}
                                onChange={(e) => changeUniversity(e.target.value)}
                                options={universityOptions}
                                placeholder={selectPlaceholder(data.university, data.university_id, !data.country_id ? 'Select a country first' : 'Select a university')}
                                disabled={!data.country_id}
                                error={errors.university_id || errors.university}
                                hint={data.country_id && !universityOptions.length ? 'No universities added for this country yet.' : undefined}
                            />
                            <SelectInput
                                label="Program"
                                value={data.course_id}
                                onChange={(e) => changeCourse(e.target.value)}
                                options={courseOptions}
                                placeholder={selectPlaceholder(data.program, data.course_id, !data.university_id ? 'Select a university first' : 'Select a program')}
                                disabled={!data.university_id}
                                error={errors.course_id || errors.program}
                                hint={data.university_id && !courseOptions.length ? 'No programs added for this university yet.' : undefined}
                            />
                            <Field
                                label="Intake"
                                error={errors.intake}
                                hint={selectedCourse?.intakes?.length ? 'Months offered by the selected program.' : undefined}
                            >
                                <div className="grid grid-cols-2 gap-3">
                                    <select
                                        aria-label="Intake month"
                                        value={intakeMonth}
                                        onChange={(e) => changeIntake(e.target.value, intakeYear)}
                                        className={fieldClasses(errors.intake, 'h-10 pr-8')}
                                    >
                                        <option value="">Month</option>
                                        {monthOptions.map((month) => (
                                            <option key={month} value={month}>
                                                {month}
                                            </option>
                                        ))}
                                    </select>
                                    <select
                                        aria-label="Intake year"
                                        value={intakeYear}
                                        onChange={(e) => changeIntake(intakeMonth, e.target.value)}
                                        className={fieldClasses(errors.intake, 'h-10 pr-8')}
                                    >
                                        <option value="">Year</option>
                                        {yearOptions.map((year) => (
                                            <option key={year} value={year}>
                                                {year}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </Field>
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Story" />
                        <CardBody className="grid gap-5">
                            <TextArea
                                label="Headline quote"
                                value={data.headline}
                                onChange={(e) => setData('headline', e.target.value)}
                                error={errors.headline}
                                rows={2}
                                maxLength={200}
                                hint={`A short quote shown on the story card (${data.headline.length}/200).`}
                                required
                            />
                            <TextArea
                                label="Full story"
                                value={data.story}
                                onChange={(e) => setData('story', e.target.value)}
                                error={errors.story}
                                rows={8}
                                hint="Leave a blank line between paragraphs."
                            />
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Photo gallery" description={`Up to ${maxGallery} extra photos (JPG, PNG or WEBP, max 4MB each).`} />
                        <CardBody>
                            <div className="grid grid-cols-3 gap-3 sm:grid-cols-4">
                                {existingGallery.map((item) => {
                                    const removed = data.remove_gallery.includes(item.path);
                                    return (
                                        <div key={item.path} className="relative aspect-square overflow-hidden rounded-lg bg-slate-100">
                                            <img src={item.url} alt="" className={cn('h-full w-full object-cover transition', removed && 'opacity-30 grayscale')} />
                                            <button
                                                type="button"
                                                onClick={() => toggleRemove(item.path)}
                                                className={cn(
                                                    'absolute top-1.5 right-1.5 rounded-full p-1.5 shadow',
                                                    removed ? 'bg-white text-slate-700' : 'bg-red-600 text-white hover:bg-red-700',
                                                )}
                                                aria-label={removed ? 'Keep photo' : 'Remove photo'}
                                                title={removed ? 'Keep photo' : 'Remove photo'}
                                            >
                                                {removed ? <RotateCcw className="h-3.5 w-3.5" /> : <Trash2 className="h-3.5 w-3.5" />}
                                            </button>
                                        </div>
                                    );
                                })}
                                {data.gallery.map((file, index) => (
                                    <NewPhoto
                                        key={`${file.name}-${index}`}
                                        file={file}
                                        onRemove={() => setData('gallery', data.gallery.filter((_, i) => i !== index))}
                                    />
                                ))}
                                {remaining > 0 && (
                                    <label className="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed border-slate-200 bg-slate-50 text-slate-400 transition hover:border-brand-400 hover:bg-brand-50/50 hover:text-brand-600">
                                        <ImagePlus className="h-6 w-6" />
                                        <span className="text-xs font-medium">Add photos</span>
                                        <input
                                            type="file"
                                            multiple
                                            accept="image/png,image/jpeg,image/webp"
                                            className="sr-only"
                                            onChange={(e) => {
                                                addGalleryFiles(e.target.files ?? []);
                                                e.target.value = '';
                                            }}
                                        />
                                    </label>
                                )}
                            </div>
                            <InputError message={galleryError} />
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Video (optional)" description="Upload a video file, or paste a YouTube / Vimeo link." />
                        <CardBody className="grid gap-5">
                            <VideoInput
                                value={data.video}
                                currentUrl={data.remove_video ? null : story?.video_file_url}
                                onChange={(file) => setData('video', file)}
                                onRemoveCurrent={() => setData('remove_video', true)}
                                error={errors.video}
                            />
                            {data.remove_video && !data.video && (
                                <p className="flex items-center gap-2 text-sm text-slate-500">
                                    The current video will be removed.
                                    <button type="button" onClick={() => setData('remove_video', false)} className="font-medium text-brand-600 hover:underline">
                                        Undo
                                    </button>
                                </p>
                            )}
                            <TextInput
                                label="YouTube or Vimeo link"
                                type="url"
                                value={data.video_url}
                                onChange={(e) => setData('video_url', e.target.value)}
                                error={errors.video_url}
                                placeholder="https://www.youtube.com/watch?v=…"
                                hint="If both are given, the uploaded video is shown."
                            />
                        </CardBody>
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card>
                        <CardHeader title="Display" />
                        <CardBody className="space-y-5">
                            <ImageInput
                                label="Main photo"
                                value={data.photo}
                                currentUrl={story?.photo_url}
                                onChange={(file) => setData('photo', file)}
                                error={errors.photo}
                                aspect="aspect-[4/3]"
                                hint="JPG, PNG or WEBP, max 4MB"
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
                            <FeaturedFields
                                data={data}
                                setData={setData}
                                errors={errors}
                                wasFeatured={story?.is_featured}
                                featuredCount={featuredCount}
                                maxFeatured={maxFeatured}
                                sectionName="Success stories"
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
                    {progress && (
                        <div className="rounded-lg bg-white p-3 shadow-sm ring-1 ring-slate-200">
                            <div className="flex justify-between text-xs font-medium text-slate-600">
                                <span>Uploading…</span>
                                <span>{progress.percentage}%</span>
                            </div>
                            <div className="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div className="h-full rounded-full bg-brand-600 transition-all" style={{ width: `${progress.percentage}%` }} />
                            </div>
                        </div>
                    )}
                    <Button type="submit" size="lg" className="w-full" loading={processing}>
                        {editing ? 'Save changes' : 'Create story'}
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}

function NewPhoto({ file, onRemove }) {
    const [url, setUrl] = useState(null);

    useEffect(() => {
        const objectUrl = URL.createObjectURL(file);
        setUrl(objectUrl);
        return () => URL.revokeObjectURL(objectUrl);
    }, [file]);

    return (
        <div className="relative aspect-square overflow-hidden rounded-lg bg-slate-100 ring-2 ring-brand-500">
            {url && <img src={url} alt="" className="h-full w-full object-cover" />}
            <span className="absolute bottom-1.5 left-1.5 rounded bg-brand-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">New</span>
            <button type="button" onClick={onRemove} className="absolute top-1.5 right-1.5 rounded-full bg-white p-1.5 text-slate-700 shadow" aria-label="Remove photo">
                <X className="h-3.5 w-3.5" />
            </button>
        </div>
    );
}

function VideoInput({ value, currentUrl, onChange, onRemoveCurrent, error }) {
    const id = useId();
    const [preview, setPreview] = useState(null);

    useEffect(() => {
        if (!(value instanceof File)) {
            setPreview(null);
            return undefined;
        }
        const url = URL.createObjectURL(value);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [value]);

    const shown = preview || currentUrl;

    return (
        <Field label="Video file" error={error} hint="MP4, WEBM or MOV, max 100MB" id={id}>
            {shown ? (
                <div className="space-y-2">
                    <video src={shown} controls className="aspect-video w-full rounded-lg bg-black" />
                    <div className="flex flex-wrap gap-3 text-xs font-medium">
                        <label htmlFor={id} className="cursor-pointer text-brand-600 hover:underline">
                            Replace video
                        </label>
                        {preview ? (
                            <button type="button" onClick={() => onChange(null)} className="text-slate-500 hover:text-red-600">
                                Remove new video
                            </button>
                        ) : (
                            <button type="button" onClick={onRemoveCurrent} className="text-slate-500 hover:text-red-600">
                                Remove video
                            </button>
                        )}
                    </div>
                </div>
            ) : (
                <label
                    htmlFor={id}
                    className={cn(
                        'flex aspect-[3/1] w-full cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed bg-slate-50 text-slate-400 transition hover:border-brand-400 hover:bg-brand-50/50 hover:text-brand-600',
                        error ? 'border-red-300' : 'border-slate-200',
                    )}
                >
                    <Film className="h-7 w-7" />
                    <span className="text-xs font-medium">Click to upload a video</span>
                </label>
            )}
            <input
                id={id}
                type="file"
                accept="video/mp4,video/webm,video/quicktime"
                className="sr-only"
                onChange={(e) => {
                    onChange(e.target.files?.[0] ?? null);
                    e.target.value = '';
                }}
            />
        </Field>
    );
}
