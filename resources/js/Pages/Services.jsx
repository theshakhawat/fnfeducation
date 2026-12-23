import { Link } from '@inertiajs/react';
import { ArrowRight, ChevronRight } from 'lucide-react';
import Button from '@/Components/Button';
import CallToAction from '@/Components/Site/CallToAction';
import JourneySteps from '@/Components/Site/JourneySteps';
import SiteLayout from '@/Layouts/SiteLayout';
import { ServiceIcon } from '@/lib/serviceIcons';
import { cn, isExternalUrl } from '@/lib/utils';

export default function Services({ page, services, destinations }) {
    return (
        <SiteLayout
            title="Our Services"
            description="Free counselling, course selection, applications, scholarships, visa and pre-departure support for students who want to study abroad."
            destinations={destinations}
        >
            {/* Page banner */}
            <section className="relative isolate overflow-hidden bg-navy-950">
                {page.hero_image_url && <img src={page.hero_image_url} alt="" className="absolute inset-0 -z-10 h-full w-full object-cover" />}
                <div className="absolute inset-0 -z-10 bg-linear-to-r from-navy-950/95 via-navy-950/85 to-navy-950/50" />
                <div className="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8 lg:py-24">
                    <nav className="flex items-center gap-1.5 text-sm text-navy-300" aria-label="Breadcrumb">
                        <Link href="/" className="hover:text-white">
                            Home
                        </Link>
                        <ChevronRight className="h-4 w-4" />
                        <span className="text-white">Our services</span>
                    </nav>
                    <h1 className="mt-4 max-w-3xl text-4xl font-bold tracking-tight text-white sm:text-5xl">
                        {page.hero_title}
                        {page.hero_highlight && <span className="text-brand-500"> {page.hero_highlight}</span>}
                        {page.hero_title_end && ` ${page.hero_title_end}`}
                    </h1>
                    {page.hero_text && <p className="mt-4 max-w-2xl text-base text-navy-100 sm:text-lg">{page.hero_text}</p>}
                    <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                        {page.hero_primary_label && page.hero_primary_url && (
                            <Button href={page.hero_primary_url} external={isExternalUrl(page.hero_primary_url)} size="lg" pill>
                                {page.hero_primary_label} <ArrowRight className="h-4 w-4" />
                            </Button>
                        )}
                        {page.hero_secondary_label && page.hero_secondary_url && (
                            <Button
                                href={page.hero_secondary_url}
                                external={isExternalUrl(page.hero_secondary_url)}
                                size="lg"
                                variant="ghost"
                                pill
                                className="text-white! ring-1 ring-white/50 hover:bg-white/10!"
                            >
                                {page.hero_secondary_label}
                            </Button>
                        )}
                    </div>
                </div>
            </section>

            {services.length > 0 ? (
                <>
                    {/* Overview grid */}
                    <section className="py-16 sm:py-20">
                        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                            <div className="mb-10 max-w-2xl">
                                {page.list_eyebrow && <p className="text-sm font-semibold tracking-wide text-brand-600 uppercase">{page.list_eyebrow}</p>}
                                <h2 className="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">{page.list_title}</h2>
                                {page.list_text && <p className="mt-3 text-navy-600">{page.list_text}</p>}
                            </div>
                            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {services.map((service) => (
                                    <a
                                        key={service.id}
                                        href={`#${service.slug}`}
                                        className="group flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md"
                                    >
                                        <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                                            <ServiceIcon name={service.icon} className="h-6 w-6" />
                                        </span>
                                        <h3 className="mt-5 text-lg font-semibold text-navy-900">{service.title}</h3>
                                        <p className="mt-2 flex-1 text-sm leading-relaxed text-navy-600">{service.short_description}</p>
                                        <span className="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-600">
                                            Learn more <ArrowRight className="h-4 w-4 transition group-hover:translate-x-0.5" />
                                        </span>
                                    </a>
                                ))}
                            </div>
                        </div>
                    </section>

                    {/* Detailed sections */}
                    <section className="bg-surface py-16 sm:py-20">
                        <div className="mx-auto max-w-7xl space-y-16 px-4 sm:space-y-20 sm:px-6 lg:px-8">
                            {services.map((service, index) => (
                                <ServiceDetail key={service.id} service={service} reversed={index % 2 === 1} page={page} />
                            ))}
                        </div>
                    </section>
                </>
            ) : (
                <section className="py-20 text-center">
                    <p className="text-navy-600">Our services will be listed here soon.</p>
                </section>
            )}

            {page.journey_enabled && <JourneySteps />}
            {page.cta_enabled && <CallToAction />}
        </SiteLayout>
    );
}

function ServiceDetail({ service, reversed, page }) {
    const paragraphs = (service.description || service.short_description).split(/\n\s*\n/).filter(Boolean);

    return (
        <article id={service.slug} className="grid scroll-mt-28 items-center gap-8 lg:grid-cols-2 lg:gap-14">
            <div className={cn(reversed && 'lg:order-2')}>
                {service.image_url ? (
                    <img src={service.image_url} alt={service.title} loading="lazy" className="aspect-[4/3] w-full rounded-3xl object-cover shadow-lg" />
                ) : (
                    <div className="relative flex aspect-[4/3] w-full items-center justify-center overflow-hidden rounded-3xl bg-linear-to-br from-navy-900 to-navy-700 shadow-lg">
                        <div className="absolute -top-16 -right-16 h-64 w-64 rounded-full bg-brand-600/30 blur-3xl" />
                        <div className="absolute -bottom-20 -left-10 h-64 w-64 rounded-full bg-brand-500/20 blur-3xl" />
                        <span className="relative flex h-28 w-28 items-center justify-center rounded-3xl bg-brand-600 text-white shadow-2xl shadow-brand-900/40 sm:h-32 sm:w-32">
                            <ServiceIcon name={service.icon} className="h-14 w-14 sm:h-16 sm:w-16" />
                        </span>
                    </div>
                )}
            </div>
            <div className={cn('min-w-0', reversed && 'lg:order-1')}>
                <span className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                    <ServiceIcon name={service.icon} className="h-5 w-5" />
                </span>
                <h2 className="mt-4 text-2xl font-bold tracking-tight text-navy-900 sm:text-3xl">{service.title}</h2>
                <div className="mt-4 space-y-4 leading-relaxed text-navy-600">
                    {paragraphs.map((paragraph, i) => (
                        <p key={i} className="break-words whitespace-pre-line">
                            {paragraph}
                        </p>
                    ))}
                </div>
                {page.detail_label && page.detail_url && (
                    <Button href={page.detail_url} external={isExternalUrl(page.detail_url)} pill className="mt-7">
                        {page.detail_label} <ArrowRight className="h-4 w-4" />
                    </Button>
                )}
            </div>
        </article>
    );
}
