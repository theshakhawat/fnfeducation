import { Link } from '@inertiajs/react';
import { GraduationCap, Images, PlayCircle, Quote } from 'lucide-react';
import { flagUrl } from '@/lib/site';
import { cn } from '@/lib/utils';

export const hasVideo = (story) => Boolean(story.video_file_url || story.video_embed_url);

/** Success story card linking to the story's own page. */
export default function StoryCard({ story, className }) {
    const flag = flagUrl(story.country);
    const photoCount = 1 + (story.gallery_urls?.length ?? 0);

    return (
        <Link
            href={`/success-stories/${story.slug}`}
            className={cn(
                'group flex h-full w-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:outline-none',
                className,
            )}
        >
            <div className="relative aspect-[4/3] w-full overflow-hidden bg-navy-100">
                {story.photo_url ? (
                    <img
                        src={story.photo_url}
                        alt={story.student_name}
                        loading="lazy"
                        className="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                    />
                ) : (
                    <span className="flex h-full items-center justify-center text-navy-300">
                        <GraduationCap className="h-12 w-12" />
                    </span>
                )}
                <div className="absolute inset-0 bg-linear-to-t from-navy-950/70 via-transparent to-transparent" />
                {hasVideo(story) && (
                    <span className="absolute inset-0 flex items-center justify-center">
                        <span className="flex h-14 w-14 items-center justify-center rounded-full bg-white/90 text-brand-600 shadow-lg transition group-hover:scale-110">
                            <PlayCircle className="h-8 w-8" />
                        </span>
                    </span>
                )}
                <div className="absolute right-3 bottom-3 left-3 flex items-center justify-between gap-2">
                    {story.country && (
                        <span className="inline-flex min-w-0 items-center gap-1.5 rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-navy-800">
                            {flag && <img src={flag} alt="" className="h-3 w-4.5 shrink-0 rounded-[2px] object-cover" />}
                            <span className="truncate">{story.country.name}</span>
                        </span>
                    )}
                    {photoCount > 1 && (
                        <span className="inline-flex shrink-0 items-center gap-1 rounded-full bg-navy-950/70 px-2 py-1 text-xs font-medium text-white">
                            <Images className="h-3.5 w-3.5" /> {photoCount}
                        </span>
                    )}
                </div>
            </div>
            <div className="flex flex-1 flex-col p-5">
                <Quote className="h-6 w-6 text-brand-200" />
                <p className="mt-2 line-clamp-3 text-[15px] leading-relaxed font-medium text-navy-800">{story.headline}</p>
                <div className="mt-auto pt-5">
                    <p className="font-bold text-navy-900">{story.student_name}</p>
                    <p className="mt-0.5 line-clamp-1 text-sm text-navy-500">{[story.university, story.intake].filter(Boolean).join(' · ')}</p>
                    <span className="mt-3 inline-block text-sm font-semibold text-brand-600 group-hover:underline">Read story →</span>
                </div>
            </div>
        </Link>
    );
}
