import { Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ChevronRight,
    Clock,
    Compass,
    Eye,
    HeartHandshake,
    Mail,
    MapPin,
    MessageCircle,
    Phone,
    ShieldCheck,
    Sparkles,
    Target,
    Users,
} from 'lucide-react';
import Button from '@/Components/Button';
import CallToAction from '@/Components/Site/CallToAction';
import JourneySteps from '@/Components/Site/JourneySteps';
import StoryCard from '@/Components/Site/StoryCard';
import SiteLayout from '@/Layouts/SiteLayout';
import { whatsappUrl } from '@/lib/consultations';
import { isExternalUrl } from '@/lib/utils';
import { flagUrl } from '@/lib/site';
import { ServiceIcon } from '@/lib/serviceIcons';

/** Icons for the values cards, in order (repeats when there are more values). */
const valueIcons = [ShieldCheck, HeartHandshake, Compass, Sparkles, Target, Eye, Users, MessageCircle];

export default function About({ page, stats, destinations, services, stories }) {
    const { site } = usePage().props;

    const numbers = [
        { value: stats.countries, label: 'Study destinations' },
        { value: stats.universities, label: 'Partner universities' },
        { value: stats.courses, label: 'Courses to choose from' },
        { value: stats.stories, label: 'Success stories' },
    ];

    const countryNames = destinations.length ? destinations.map((d) => d.name).join(', ') : 'leading study destinations';
    const whoParagraphs = (page.who_text ?? '')
        .replaceAll('{countries}', countryNames)
        .split(/\n\s*\n/)
        .filter((paragraph) => paragraph.trim());

    return (
        <SiteLayout
            title="About Us"
            description="FNF Education is a study abroad consultancy in Bangladesh offering free counselling, admissions and visa support."
            destinations={destinations}
        >
            {/* Hero */}
            <section className="relative isolate overflow-hidden bg-navy-950">
                {page.hero_image_url && <img src={page.hero_image_url} alt="" className="absolute inset-0 -z-10 h-full w-full object-cover opacity-30" />}
                <div className="absolute inset-0 -z-10 bg-linear-to-r from-navy-950 via-navy-950/85 to-navy-950/40" />
                <div className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
                    <nav className="flex items-center gap-1.5 text-sm text-navy-300" aria-label="Breadcrumb">
                        <Link href="/" className="hover:text-white">
                            Home
                        </Link>
                        <ChevronRight className="h-4 w-4" />
                        <span className="text-white">About us</span>
                    </nav>
                    <h1 className="mt-4 max-w-3xl text-3xl font-bold tracking-tight text-white sm:text-5xl">{page.hero_title}</h1>
                    {page.hero_text && <p className="mt-5 max-w-2xl text-lg text-navy-200">{page.hero_text}</p>}
                    <div className="mt-8 flex flex-wrap gap-3">
                        <BlockButton label={page.hero_primary_label} url={page.hero_primary_url} size="lg" pill />
                        <BlockButton
                            label={page.hero_secondary_label}
                            url={page.hero_secondary_url}
                            size="lg"
                            pill
                            variant="secondary"
                            className="border-white/30! bg-white/10! text-white! hover:bg-white/20!"
                        />
                    </div>
                </div>
            </section>

            {/* Who we are */}
            <section className="py-16 sm:py-20">
                <div className="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
                    <div>
                        {page.who_eyebrow && <p className="text-sm font-semibold tracking-wide text-brand-600 uppercase">{page.who_eyebrow}</p>}
                        <h2 className="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">{page.who_title}</h2>
                        <div className="mt-5 space-y-4 leading-relaxed text-navy-600">
                            {whoParagraphs.map((paragraph, index) => (
                                <p key={index} className="whitespace-pre-line">
                                    {paragraph}
                                </p>
                            ))}
                        </div>
                        {page.who_numbers && (
                            <dl className="mt-8 grid grid-cols-2 gap-4">
                                {numbers.map((item) => (
                                    <div key={item.label} className="rounded-2xl border border-slate-200 bg-surface p-4">
                                        <dd className="text-3xl font-bold text-brand-600">{item.value}+</dd>
                                        <dt className="mt-1 text-sm text-navy-600">{item.label}</dt>
                                    </div>
                                ))}
                            </dl>
                        )}
                    </div>
                    <div className="relative">
                        {page.who_image_url && (
                            <img
                                src={page.who_image_url}
                                alt=""
                                loading="lazy"
                                className="aspect-[4/5] w-full rounded-3xl object-cover shadow-xl sm:aspect-[5/4] lg:aspect-[4/5]"
                            />
                        )}
                        {page.who_small_image_url && (
                            <img
                                src={page.who_small_image_url}
                                alt=""
                                loading="lazy"
                                className="absolute -bottom-6 -left-4 hidden w-48 rounded-2xl border-4 border-white object-cover shadow-xl sm:block lg:-left-8"
                            />
                        )}
                    </div>
                </div>
            </section>

            {/* Mission, vision & values */}
            <section className="bg-surface py-16 sm:py-20">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="grid gap-6 md:grid-cols-2">
                        <div className="rounded-3xl bg-navy-950 p-8 text-navy-200">
                            <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-600 text-white">
                                <Target className="h-6 w-6" />
                            </span>
                            <h3 className="mt-5 text-2xl font-bold text-white">{page.mission_title}</h3>
                            <p className="mt-3 leading-relaxed whitespace-pre-line">{page.mission_text}</p>
                        </div>
                        <div className="rounded-3xl border border-slate-200 bg-white p-8">
                            <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                <Eye className="h-6 w-6" />
                            </span>
                            <h3 className="mt-5 text-2xl font-bold text-navy-900">{page.vision_title}</h3>
                            <p className="mt-3 leading-relaxed whitespace-pre-line text-navy-600">{page.vision_text}</p>
                        </div>
                    </div>

                    {page.values.length > 0 && (
                        <>
                            <div className="mt-14 text-center">
                                {page.values_eyebrow && <p className="text-sm font-semibold tracking-wide text-brand-600 uppercase">{page.values_eyebrow}</p>}
                                {page.values_title && <h2 className="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">{page.values_title}</h2>}
                            </div>
                            <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                {page.values.map((value, index) => {
                                    const Icon = valueIcons[index % valueIcons.length];
                                    return (
                                        <div key={index} className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                                            <Icon className="h-8 w-8 text-brand-600" />
                                            <h3 className="mt-4 font-semibold text-navy-900">{value.title}</h3>
                                            {value.text && <p className="mt-2 text-sm leading-relaxed text-navy-600">{value.text}</p>}
                                        </div>
                                    );
                                })}
                            </div>
                        </>
                    )}
                </div>
            </section>

            {/* What we do */}
            {page.services_enabled && services.length > 0 && (
                <section className="py-16 sm:py-20">
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                {page.services_eyebrow && (
                                    <p className="text-sm font-semibold tracking-wide text-brand-600 uppercase">{page.services_eyebrow}</p>
                                )}
                                {page.services_title && (
                                    <h2 className="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">{page.services_title}</h2>
                                )}
                            </div>
                            <Link href="/services" className="inline-flex items-center gap-1 font-semibold text-brand-600 hover:text-brand-700">
                                View all services <ArrowRight className="h-4 w-4" />
                            </Link>
                        </div>
                        <div className="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            {services.map((service) => (
                                <Link
                                    key={service.id}
                                    href="/services"
                                    className="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 font-medium text-navy-800 transition hover:border-brand-300 hover:bg-brand-50"
                                >
                                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white">
                                        <ServiceIcon name={service.icon} className="h-5 w-5" />
                                    </span>
                                    {service.title}
                                </Link>
                            ))}
                        </div>

                        {destinations.length > 0 && (
                            <div className="mt-12 rounded-3xl border border-slate-200 bg-surface p-6 sm:p-8">
                                {page.countries_title && <h3 className="text-lg font-bold text-navy-900">{page.countries_title}</h3>}
                                <div className="mt-5 flex flex-wrap gap-3">
                                    {destinations.map((country) => (
                                        <Link
                                            key={country.id}
                                            href={`/courses?country=${country.id}`}
                                            className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-navy-800 transition hover:border-brand-300 hover:text-brand-700"
                                        >
                                            {flagUrl(country) && <img src={flagUrl(country)} alt="" className="h-4 w-6 rounded-[2px] object-cover" />}
                                            {country.name}
                                        </Link>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </section>
            )}

            {page.journey_enabled && <JourneySteps className="bg-surface" />}

            {/* Stories */}
            {page.stories_enabled && stories.length > 0 && (
                <section className="py-16 sm:py-20">
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                {page.stories_eyebrow && <p className="text-sm font-semibold tracking-wide text-brand-600 uppercase">{page.stories_eyebrow}</p>}
                                {page.stories_title && (
                                    <h2 className="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">{page.stories_title}</h2>
                                )}
                            </div>
                            <Link href="/success-stories" className="inline-flex items-center gap-1 font-semibold text-brand-600 hover:text-brand-700">
                                See all stories <ArrowRight className="h-4 w-4" />
                            </Link>
                        </div>
                        <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            {stories.map((story) => (
                                <StoryCard key={story.id} story={story} />
                            ))}
                        </div>
                    </div>
                </section>
            )}

            {/* Contact */}
            {page.contact_enabled && (
                <section id="contact" className="scroll-mt-24 bg-surface py-16 sm:py-20">
                    <div className={`mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:px-8 ${page.contact_map ? 'lg:grid-cols-5' : ''}`}>
                        <div className={page.contact_map ? 'lg:col-span-2' : 'max-w-2xl'}>
                            {page.contact_eyebrow && <p className="text-sm font-semibold tracking-wide text-brand-600 uppercase">{page.contact_eyebrow}</p>}
                            {page.contact_title && <h2 className="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">{page.contact_title}</h2>}
                            {page.contact_text && <p className="mt-3 text-navy-600">{page.contact_text}</p>}
                            <ul className="mt-6 space-y-4">
                                <ContactRow icon={MapPin} label="Address">
                                    {site.address}
                                </ContactRow>
                                <ContactRow icon={Phone} label="Phone">
                                    <a href={`tel:${site.phone.replace(/\s|-/g, '')}`} className="hover:text-brand-600">
                                        {site.phone}
                                    </a>
                                </ContactRow>
                                <ContactRow icon={MessageCircle} label="WhatsApp">
                                    <a href={whatsappUrl(site.phone)} target="_blank" rel="noopener noreferrer" className="hover:text-brand-600">
                                        Chat with us
                                    </a>
                                </ContactRow>
                                <ContactRow icon={Mail} label="Email">
                                    <a href={`mailto:${site.email}`} className="break-all hover:text-brand-600">
                                        {site.email}
                                    </a>
                                </ContactRow>
                                <ContactRow icon={Clock} label="Office hours">
                                    {site.office_hours}
                                </ContactRow>
                            </ul>
                            <BlockButton label={page.contact_button_label} url={page.contact_button_url} size="lg" pill className="mt-8" icon={Users} />
                        </div>
                        {page.contact_map && (
                            <div className="min-h-80 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm lg:col-span-3">
                                <iframe
                                    title="FNF Education office location"
                                    src={`https://www.google.com/maps?q=${encodeURIComponent(site.address)}&output=embed`}
                                    loading="lazy"
                                    referrerPolicy="no-referrer-when-downgrade"
                                    className="h-full min-h-80 w-full"
                                />
                            </div>
                        )}
                    </div>
                </section>
            )}

            {page.cta_enabled && <CallToAction />}
        </SiteLayout>
    );
}

/** A button from the page block; hidden when its text or link is empty. */
function BlockButton({ label, url, icon: Icon, ...props }) {
    if (!label || !url) return null;
    return (
        <Button href={url} external={isExternalUrl(url)} {...props}>
            {Icon && <Icon className="h-4 w-4" />} {label}
        </Button>
    );
}

function ContactRow({ icon: Icon, label, children }) {
    return (
        <li className="flex gap-3">
            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-brand-600 shadow-sm ring-1 ring-slate-200">
                <Icon className="h-5 w-5" />
            </span>
            <div className="min-w-0">
                <p className="text-xs font-medium tracking-wide text-navy-500 uppercase">{label}</p>
                <p className="font-medium text-navy-900">{children}</p>
            </div>
        </li>
    );
}
