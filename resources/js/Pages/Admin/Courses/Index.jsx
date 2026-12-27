import { useState } from 'react';
import { router } from '@inertiajs/react';
import { BookOpen, Pencil, Plus, Trash2 } from 'lucide-react';
import Badge, { ActiveBadge } from '@/Components/Badge';
import Button from '@/Components/Button';
import Card from '@/Components/Card';
import EmptyState from '@/Components/EmptyState';
import FilterBar from '@/Components/FilterBar';
import { FeaturedSwitch } from '@/Components/HomepageFeature';
import { ConfirmDialog } from '@/Components/Modal';
import PageHeader from '@/Components/PageHeader';
import Pagination from '@/Components/Pagination';
import { Table, TBody, Td, Th, THead, Tr } from '@/Components/Table';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatMoney } from '@/lib/utils';

export default function CoursesIndex({ courses, filters, levels, universities, featuredCount, maxFeatured }) {
    const [deleting, setDeleting] = useState(null);
    const [processing, setProcessing] = useState(false);
    const levelLabel = Object.fromEntries(levels.map((level) => [level.value, level.label]));

    const destroy = () => {
        router.delete(`/admin/courses/${deleting.id}`, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    return (
        <AdminLayout title="Courses">
            <PageHeader
                title="Courses"
                description={`Programs students can apply for. Switch on a course to show it on the homepage (${featuredCount}/${maxFeatured} shown).`}
                actions={
                    <Button href="/admin/courses/create">
                        <Plus className="h-4 w-4" /> Add course
                    </Button>
                }
            />

            <Card>
                <FilterBar
                    url="/admin/courses"
                    filters={filters}
                    searchPlaceholder="Search course title…"
                    selects={[
                        { name: 'level', placeholder: 'All levels', options: levels },
                        { name: 'university', placeholder: 'All universities', options: universities.map((u) => ({ value: String(u.id), label: u.name })) },
                        { name: 'status', placeholder: 'All courses', options: [{ value: 'featured', label: 'On homepage' }] },
                    ]}
                />

                {courses.data.length ? (
                    <Table>
                        <THead>
                            <Th>Course</Th>
                            <Th>Level</Th>
                            <Th>Duration</Th>
                            <Th>Tuition / year</Th>
                            <Th>Language test</Th>
                            <Th>Status</Th>
                            <Th>Show on homepage</Th>
                            <Th className="text-right">Actions</Th>
                        </THead>
                        <TBody>
                            {courses.data.map((course) => (
                                <Tr key={course.id}>
                                    <Td>
                                        <p className="max-w-72 truncate font-medium text-slate-800">{course.title}</p>
                                        <p className="max-w-72 truncate text-xs text-slate-500">
                                            {course.university?.name} · {course.university?.country?.name}
                                        </p>
                                    </Td>
                                    <Td>
                                        <Badge tone="green">{levelLabel[course.level] ?? course.level}</Badge>
                                    </Td>
                                    <Td className="whitespace-nowrap">{course.duration || '—'}</Td>
                                    <Td className="whitespace-nowrap">{formatMoney(course.tuition_fee, course.currency)}</Td>
                                    <Td>
                                        <p className="max-w-48 text-xs">{course.language_requirements.join(', ') || '—'}</p>
                                    </Td>
                                    <Td>
                                        <ActiveBadge active={course.is_active} />
                                    </Td>
                                    <Td>
                                        <FeaturedSwitch
                                            record={course}
                                            label={course.title}
                                            url={`/admin/courses/${course.id}/featured`}
                                            limitReached={featuredCount >= maxFeatured}
                                            maxFeatured={maxFeatured}
                                            noun="courses"
                                        />
                                    </Td>
                                    <Td>
                                        <div className="flex justify-end gap-1">
                                            <Button href={`/admin/courses/${course.id}/edit`} variant="ghost" size="icon" aria-label="Edit">
                                                <Pencil className="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                className="hover:bg-red-50! hover:text-red-600!"
                                                onClick={() => setDeleting(course)}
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
                    <EmptyState icon={BookOpen} title="No courses found" description="Try changing your filters or add a new course." />
                )}

                <Pagination meta={courses} />
            </Card>

            <ConfirmDialog
                show={!!deleting}
                onClose={() => setDeleting(null)}
                onConfirm={destroy}
                processing={processing}
                title="Delete course?"
                message={`"${deleting?.title}" will be permanently deleted.`}
            />
        </AdminLayout>
    );
}
