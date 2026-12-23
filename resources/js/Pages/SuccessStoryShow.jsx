import { useCallback, useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, BookOpen, CalendarDays, ChevronLeft, ChevronRight, GraduationCap, Landmark, MapPin, Quote, X } from 'lucide-react';
import Button from '@/Components/Button';
import Modal from '@/Components/Modal';
import StoryCard from '@/Components/Site/StoryCard';
import SiteLayout from '@/Layouts/SiteLayout';
import { flagUrl } from '@/lib/site';

export default function SuccessStoryShow({ story, related, destinations }) {
    const flag = flagUrl(story.country);
    const photos = [story.photo_url, ...(story.gallery_urls ?? []).map((item) => item.url)].filter(Boolean);
    const [viewing, setViewing] = useState(null);
    const paragraphs = (story.story ?? '').split(/\n\s*\n/).filter((p) => p.trim());

    const details = [
        { icon: MapPin, label: 'Destination', value: story.country?.name },
        { icon: Landmark, label: 'University', value: story.university },
        { icon: BookOpen, label: 'Program', value: story.program },
        { icon: CalendarDays, label: 'Intake', value: story.intake },
    ].filter((item) => item.value);

    return (
        <SiteLayout title={`${story.student_name} — Success Story`} description={story.headline} destinations={destinations}>
            {/* Hero */}
            <section className="bg-linear-to-br from-navy-950 via-navy-900 to-navy-800">
                <div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                    <nav className="flex min-w-0 items-center gap-1.5 text-sm text-navy-300" aria-label="Breadcrumb">
                        <Link href="/" className="shrink-0 hover:text-white">
                            Home
                        </Link>
                        <ChevronRight className="h-4 w-4 shrink-0" />
                        <Link href="/success-stories" className="shrink-0 hover:text-white">
                            Success stories
                        </Link>
                        <ChevronRight className="h-4 w-4 shrink-0" />
                        <span className="truncate text-white">{story.student_name}</span>
                    </nav>

                    <div className="mt-8 grid items-center gap-8 lg:grid-cols-2 lg:gap-12">
                        <div>
                            {story.country && (
                                <span className="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-sm font-semibold text-white ring-1 ring-white/15">
                                    {flag && <img src={flag} alt="" className="h-3.5 w-5 rounded-[2px] object-cover" />}
                                    Studying in {story.country.name}
                                </span>
                            )}
                            <h1 className="mt-4 text-3xl font-bold tracking-tight text-white sm:text-5xl">{story.student_name}</h1>
                            {(story.program || story.university) && (
                                <p className="mt-3 text-lg text-navy-200">{[story.program, story.university].filter(Boolean).join(' at ')}</p>
                            )}
                            <blockquote className="mt-8 flex gap-4">
                                <Quote className="h-8 w-8 shrink-0 text-brand-500" />
                                <p className="text-xl leading-relaxed font-medium text-white sm:text-2xl">{story.headline}</p>
                            </blockquote>
                        </div>
                        {story.photo_url ? (
                            <button type="button" onClick={() => setViewing(0)} className="group overflow-hidden rounded-3xl shadow-2xl ring-1 ring-white/10">
                                <img
                                    src={story.photo_url}
                                    alt={story.student_name}
                                    className="aspect-[4/3] w-full object-cover transition duration-500 group-hover:scale-105"
                                />
                            </button>
                        ) : (
                            <div className="flex aspect-[4/3] items-center justify-center rounded-3xl bg-white/5 text-navy-400">
                                <GraduationCap className="h-16 w-16" />
                            </div>
                        )}
                    </div>
                </div>
            </section>

            {/* Body */}
            <section className="py-12 sm:py-16">
                <div className="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">
                    <article className="min-w-0 space-y-10 lg:col-span-2">
                        {(story.video_file_url || story.video_embed_url) && (
                            <div>
                                <h2 className="mb-4 text-2xl font-bold text-navy-900">Watch {story.student_name.split(' ')[0]}&apos;s story</h2>
                                <div className="overflow-hidden rounded-2xl bg-black shadow-lg">
                                    {story.video_file_url ? (
                                        <video src={story.video_file_url} poster={story.photo_url ?? undefined} controls playsInline className="aspect-video w-full" />
                                    ) : (
                                        <iframe
                                            src={story.video_embed_url}
                                            title={`${story.student_name}'s story`}
                                            allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                            allowFullScreen
                                            className="aspect-video w-full"
                                        />
                                    )}
                                </div>
                            </div>
                        )}

                        {paragraphs.length > 0 && (
                            <div>
                                <h2 className="text-2xl font-bold text-navy-900">Their journey</h2>
                                <div className="mt-4 space-y-4 text-lg leading-relaxed text-navy-700">
                                    {paragraphs.map((paragraph, index) => (
                                        <p key={index}>{paragraph}</p>
                                    ))}
                                </div>
                            </div>
                        )}

                        {photos.length > 1 && (
                            <div>
                                <h2 className="text-2xl font-bold text-navy-900">Photo gallery</h2>
                                <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    {photos.map((url, index) => (
                                        <button
                                            key={url}
                                            type="button"
                                            onClick={() => setViewing(index)}
                                            className="group aspect-square overflow-hidden rounded-xl bg-slate-100"
                                            aria-label={`View photo ${index + 1}`}
                                        >
                                            <img src={url} alt="" loading="lazy" className="h-full w-full object-cover transition duration-500 group-hover:scale-105" />
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}

                        <Link href="/success-stories" className="inline-flex items-center gap-2 font-semibold text-brand-600 hover:text-brand-700">
                            <ArrowLeft className="h-4 w-4" /> Back to all stories
                        </Link>
                    </article>

                    <aside className="space-y-6 lg:sticky lg:top-28 lg:self-start">
                        {details.length > 0 && (
                            <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                                <h2 className="text-lg font-bold text-navy-900">Study details</h2>
                                <dl className="mt-4 space-y-4">
                                    {details.map(({ icon: Icon, label, value }) => (
                                        <div key={label} className="flex gap-3">
                                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                                <Icon className="h-5 w-5" />
                                            </span>
                                            <div className="min-w-0">
                                                <dt className="text-xs font-medium tracking-wide text-navy-500 uppercase">{label}</dt>
                                                <dd className="font-semibold break-words text-navy-900">{value}</dd>
                                            </div>
                                        </div>
                                    ))}
                                </dl>
                            </div>
                        )}
                        <div className="rounded-2xl bg-navy-950 p-6 text-navy-200">
                            <h2 className="text-xl font-bold text-white">Start your own success story</h2>
                            <p className="mt-2 text-sm">Talk to our counsellors for free and find the right course and university for you.</p>
                            <Button href="/book-consultation" pill className="mt-5 w-full">
                                Book a free consultation
                            </Button>
                        </div>
                    </aside>
                </div>
            </section>

            {related.length > 0 && (
                <section className="bg-surface py-12 sm:py-16">
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                            <h2 className="text-2xl font-bold text-navy-900 sm:text-3xl">More success stories</h2>
                            <Link href="/success-stories" className="inline-flex items-center gap-1 font-semibold text-brand-600 hover:text-brand-700">
                                See all stories <ArrowRight className="h-4 w-4" />
                            </Link>
                        </div>
                        <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            {related.map((item) => (
                                <StoryCard key={item.id} story={item} />
                            ))}
                        </div>
                    </div>
                </section>
            )}

            <Lightbox photos={photos} index={viewing} onChange={setViewing} name={story.student_name} />
        </SiteLayout>
    );
}

function Lightbox({ photos, index, onChange, name }) {
    const open = index !== null;
    const close = useCallback(() => onChange(null), [onChange]);
    const step = useCallback((delta) => onChange((current) => (current + delta + photos.length) % photos.length), [onChange, photos.length]);

    useEffect(() => {
        if (!open || photos.length < 2) return undefined;
        const onKey = (e) => {
            if (e.key === 'ArrowRight') step(1);
            if (e.key === 'ArrowLeft') step(-1);
        };
        document.addEventListener('keydown', onKey);
        return () => document.removeEventListener('keydown', onKey);
    }, [open, photos.length, step]);

    return (
        <Modal show={open} onClose={close} maxWidth="max-w-5xl">
            <div className="relative overflow-hidden rounded-2xl bg-navy-950">
                {open && <img src={photos[index]} alt={`${name} — photo ${index + 1}`} className="mx-auto max-h-[80dvh] w-full object-contain" />}
                <button type="button" onClick={close} className="absolute top-3 right-3 rounded-full bg-white/90 p-2 text-navy-900 shadow hover:bg-white" aria-label="Close">
                    <X className="h-5 w-5" />
                </button>
                {photos.length > 1 && (
                    <>
                        <button
                            type="button"
                            onClick={() => step(-1)}
                            className="absolute top-1/2 left-3 -translate-y-1/2 rounded-full bg-white/90 p-2 text-navy-900 shadow hover:bg-white"
                            aria-label="Previous photo"
                        >
                            <ChevronLeft className="h-5 w-5" />
                        </button>
                        <button
                            type="button"
                            onClick={() => step(1)}
                            className="absolute top-1/2 right-3 -translate-y-1/2 rounded-full bg-white/90 p-2 text-navy-900 shadow hover:bg-white"
                            aria-label="Next photo"
                        >
                            <ChevronRight className="h-5 w-5" />
                        </button>
                        <span className="absolute bottom-3 left-1/2 -translate-x-1/2 rounded-full bg-navy-950/70 px-3 py-1 text-xs font-medium text-white">
                            {index + 1} / {photos.length}
                        </span>
                    </>
                )}
            </div>
        </Modal>
    );
}
