import { useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { InputError, Label, SelectInput, TextArea, TextInput, Toggle } from '@/Components/Form';
import { FeaturedFields } from '@/Components/HomepageFeature';
import LanguageTestFields from '@/Components/LanguageTestFields';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';
import { cn } from '@/lib/utils';

const currencies = ['USD', 'GBP', 'CAD', 'AUD', 'EUR', 'NZD', 'MYR', 'SEK', 'DKK'].map((c) => ({ value: c, label: c }));

export default function CourseForm({ course, universities, levels, languageTests, intakeMonths, featuredCount, maxFeatured }) {
    const editing = !!course;

    const { data, setData, post, put, processing, errors } = useForm({
        university_id: course?.university_id ? String(course.university_id) : '',
        title: course?.title ?? '',
        slug: course?.slug ?? '',
        level: course?.level ?? '',
        duration: course?.duration ?? '',
        tuition_fee: course?.tuition_fee ?? '',
        currency: course?.currency ?? 'USD',
        intakes: course?.intakes ?? [],
        language_tests: course?.language_tests ?? [],
        description: course?.description ?? '',
        is_active: course?.is_active ?? true,
        is_featured: course?.is_featured ?? false,
        featured_order: course?.featured_order ?? '',
    });

    const toggleIntake = (month) =>
        setData('intakes', data.intakes.includes(month) ? data.intakes.filter((m) => m !== month) : [...data.intakes, month]);

    const submit = (e) => {
        e.preventDefault();
        if (editing) {
            put(`/admin/courses/${course.id}`, { preserveScroll: true });
        } else {
            post('/admin/courses', { preserveScroll: true });
        }
    };

    const title = editing ? 'Edit course' : 'Add course';
    const intakeError = errors.intakes || Object.entries(errors).find(([key]) => key.startsWith('intakes.'))?.[1];

    return (
        <AdminLayout title={title}>
            <PageHeader
                title={title}
                actions={
                    <Button href="/admin/courses" variant="secondary">
                        <ArrowLeft className="h-4 w-4" /> Back
                    </Button>
                }
            />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader title="Course details" />
                    <CardBody className="grid gap-5 sm:grid-cols-2">
                        <TextInput
                            label="Title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            error={errors.title}
                            required
                            className="sm:col-span-2"
                        />
                        <SelectInput
                            label="University"
                            value={data.university_id}
                            onChange={(e) => setData('university_id', e.target.value)}
                            options={universities.map((u) => ({ value: String(u.id), label: u.name }))}
                            placeholder="Select a university"
                            error={errors.university_id}
                            required
                        />
                        <SelectInput
                            label="Level"
                            value={data.level}
                            onChange={(e) => setData('level', e.target.value)}
                            options={levels}
                            placeholder="Select a level"
                            error={errors.level}
                            required
                        />
                        <TextInput
                            label="Duration"
                            value={data.duration}
                            onChange={(e) => setData('duration', e.target.value)}
                            error={errors.duration}
                            placeholder="e.g. 1 year"
                            className="sm:col-span-2"
                        />
                        <TextInput
                            label="Tuition fee (per year)"
                            type="number"
                            min="0"
                            step="0.01"
                            value={data.tuition_fee}
                            onChange={(e) => setData('tuition_fee', e.target.value)}
                            error={errors.tuition_fee}
                        />
                        <SelectInput
                            label="Currency"
                            value={data.currency}
                            onChange={(e) => setData('currency', e.target.value)}
                            options={currencies}
                            error={errors.currency}
                            required
                        />
                        <LanguageTestFields
                            tests={languageTests}
                            value={data.language_tests}
                            onChange={(value) => setData('language_tests', value)}
                            errors={errors}
                            className="sm:col-span-2"
                        />
                        <div className="sm:col-span-2">
                            <Label>Intakes</Label>
                            <div className="flex flex-wrap gap-2">
                                {intakeMonths.map((month) => {
                                    const selected = data.intakes.includes(month);
                                    return (
                                        <button
                                            key={month}
                                            type="button"
                                            onClick={() => toggleIntake(month)}
                                            aria-pressed={selected}
                                            className={cn(
                                                'rounded-full border px-3 py-1.5 text-xs font-medium transition',
                                                selected
                                                    ? 'border-brand-600 bg-brand-600 text-white'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700',
                                            )}
                                        >
                                            {month.slice(0, 3)}
                                        </button>
                                    );
                                })}
                            </div>
                            <InputError message={intakeError} />
                        </div>
                        <TextInput
                            label="Slug"
                            value={data.slug}
                            onChange={(e) => setData('slug', e.target.value)}
                            error={errors.slug}
                            hint="Leave empty to generate from the title."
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
                        <CardHeader title="Visibility" />
                        <CardBody>
                            <Toggle
                                label="Active"
                                description="Students can see and apply."
                                checked={data.is_active}
                                onChange={(value) => setData('is_active', value)}
                                error={errors.is_active}
                            />
                            <FeaturedFields
                                data={data}
                                setData={setData}
                                errors={errors}
                                wasFeatured={course?.is_featured}
                                featuredCount={featuredCount}
                                maxFeatured={maxFeatured}
                                sectionName="Popular courses"
                            />
                        </CardBody>
                    </Card>
                    <Button type="submit" size="lg" className="w-full" loading={processing}>
                        {editing ? 'Save changes' : 'Create course'}
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}
