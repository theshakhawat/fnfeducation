import { useState } from 'react';
import { router } from '@inertiajs/react';
import { Images, Pencil, PlayCircle, Plus, Trash2, Trophy } from 'lucide-react';
import { ActiveBadge } from '@/Components/Badge';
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

export default function SuccessStoriesIndex({ stories, filters, countries, featuredCount, maxFeatured }) {
    const [deleting, setDeleting] = useState(null);
    const [processing, setProcessing] = useState(false);

    const destroy = () => {
        router.delete(`/admin/success-stories/${deleting.id}`, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    return (
        <AdminLayout title="Success Stories">
            <PageHeader
                title="Success Stories"
                description={`Students' photos, videos and stories shown on the website. Switch on a story to show it on the homepage (${featuredCount}/${maxFeatured} shown).`}
                actions={
                    <Button href="/admin/success-stories/create">
                        <Plus className="h-4 w-4" /> Add story
                    </Button>
                }
            />

            <Card>
                <FilterBar
                    url="/admin/success-stories"
                    filters={filters}
                    searchPlaceholder="Search student or university…"
                    selects={[
                        { name: 'country', placeholder: 'All countries', options: countries },
                        {
                            name: 'status',
                            placeholder: 'All statuses',
                            options: [
                                { value: 'active', label: 'Active' },
                                { value: 'inactive', label: 'Inactive' },
                                { value: 'featured', label: 'On homepage' },
                            ],
                        },
                    ]}
                />

                {stories.data.length ? (
                    <Table>
                        <THead>
                            <Th>Student</Th>
                            <Th>Destination</Th>
                            <Th>Media</Th>
                            <Th>Status</Th>
                            <Th>Show on homepage</Th>
                            <Th className="text-right">Actions</Th>
                        </THead>
                        <TBody>
                            {stories.data.map((story) => (
                                <Tr key={story.id}>
                                    <Td>
                                        <div className="flex items-center gap-3">
                                            {story.photo_url ? (
                                                <img src={story.photo_url} alt="" className="h-11 w-11 shrink-0 rounded-lg object-cover" />
                                            ) : (
                                                <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                                    <Trophy className="h-5 w-5" />
                                                </span>
                                            )}
                                            <div className="min-w-0">
                                                <p className="max-w-60 truncate font-medium text-slate-800">{story.student_name}</p>
                                                <p className="max-w-60 truncate text-xs text-slate-500">{story.university ?? '—'}</p>
                                            </div>
                                        </div>
                                    </Td>
                                    <Td className="whitespace-nowrap">{story.country?.name ?? '—'}</Td>
                                    <Td>
                                        <div className="flex items-center gap-3 text-xs text-slate-500">
                                            <span className="inline-flex items-center gap-1" title="Photos">
                                                <Images className="h-4 w-4" /> {(story.photo ? 1 : 0) + (story.gallery?.length ?? 0)}
                                            </span>
                                            {(story.video || story.video_url) && (
                                                <span className="inline-flex items-center gap-1 text-brand-600" title="Has video">
                                                    <PlayCircle className="h-4 w-4" /> Video
                                                </span>
                                            )}
                                        </div>
                                    </Td>
                                    <Td>
                                        <ActiveBadge active={story.is_active} />
                                    </Td>
                                    <Td>
                                        <FeaturedSwitch
                                            record={story}
                                            label={story.student_name}
                                            url={`/admin/success-stories/${story.id}/featured`}
                                            limitReached={featuredCount >= maxFeatured}
                                            maxFeatured={maxFeatured}
                                            noun="stories"
                                        />
                                    </Td>
                                    <Td>
                                        <div className="flex justify-end gap-1">
                                            <Button href={`/admin/success-stories/${story.id}/edit`} variant="ghost" size="icon" aria-label="Edit">
                                                <Pencil className="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                className="hover:bg-red-50! hover:text-red-600!"
                                                onClick={() => setDeleting(story)}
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
                    <EmptyState
                        icon={Trophy}
                        title="No success stories found"
                        description="Share photos and videos of students who are now studying abroad."
                        action={
                            <Button href="/admin/success-stories/create" size="sm">
                                <Plus className="h-4 w-4" /> Add story
                            </Button>
                        }
                    />
                )}

                <Pagination meta={stories} />
            </Card>

            <ConfirmDialog
                show={!!deleting}
                onClose={() => setDeleting(null)}
                onConfirm={destroy}
                processing={processing}
                title="Delete success story?"
                message={`${deleting?.student_name}'s story, photos and video will be permanently deleted.`}
            />
        </AdminLayout>
    );
}
