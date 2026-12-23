import { useState } from 'react';
import { Link, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, ChevronRight, Clock, Mail, MapPin, MessageCircle, Phone, Send } from 'lucide-react';
import Button from '@/Components/Button';
import { PhoneInput, TextArea, TextInput } from '@/Components/Form';
import CallToAction from '@/Components/Site/CallToAction';
import RateLimitNotice from '@/Components/Site/RateLimitNotice';
import SiteLayout from '@/Layouts/SiteLayout';
import { whatsappUrl } from '@/lib/consultations';

export default function Contact({ page, destinations }) {
    const { site } = usePage().props;
    const [sent, setSent] = useState(false);

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        name: '',
        phone: '',
        email: '',
        subject: '',
        message: '',
    });

    const change = (field) => (e) => {
        setData(field, typeof e === 'string' ? e : e.target.value);
        clearErrors(field);
        setSent(false);
    };

    const submit = (e) => {
        e.preventDefault();
        post('/contact', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setSent(true);
            },
        });
    };

    return (
        <SiteLayout title="Contact Us" description={page.hero_text} destinations={destinations}>
            {/* Hero */}
            <section className="relative isolate overflow-hidden bg-navy-950">
                {page.hero_image_url && <img src={page.hero_image_url} alt="" className="absolute inset-0 -z-10 h-full w-full object-cover opacity-30" />}
                <div className="absolute inset-0 -z-10 bg-linear-to-r from-navy-950 via-navy-950/85 to-navy-950/40" />
                <div className="mx-auto max-w-7xl px-4 pt-14 pb-28 sm:px-6 lg:px-8 lg:pt-20">
                    <nav className="flex items-center gap-1.5 text-sm text-navy-300" aria-label="Breadcrumb">
                        <Link href="/" className="hover:text-white">
                            Home
                        </Link>
                        <ChevronRight className="h-4 w-4" />
                        <span className="text-white">Contact us</span>
                    </nav>
                    {page.hero_eyebrow && <p className="mt-6 text-sm font-semibold tracking-wide text-brand-400 uppercase">{page.hero_eyebrow}</p>}
                    <h1 className="mt-2 max-w-3xl text-3xl font-bold tracking-tight text-white sm:text-5xl">{page.hero_title}</h1>
                    {page.hero_text && <p className="mt-5 max-w-2xl text-lg text-navy-200">{page.hero_text}</p>}
                </div>
            </section>

            <div className="relative mx-auto -mt-16 grid max-w-7xl gap-6 px-4 pb-16 sm:px-6 lg:grid-cols-5 lg:px-8">
                {/* Office details */}
                <aside className="space-y-6 lg:col-span-2">
                    <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl sm:p-8">
                        {page.info_title && <h2 className="text-xl font-bold text-navy-900">{page.info_title}</h2>}
                        {page.office_name && <p className="mt-1 text-sm font-medium text-brand-600">{page.office_name}</p>}
                        <ul className="mt-6 space-y-5">
                            {site.address && (
                                <ContactRow icon={MapPin} label="Address">
                                    {site.address}
                                </ContactRow>
                            )}
                            {site.phone && (
                                <ContactRow icon={Phone} label="Phone">
                                    <a href={`tel:${site.phone.replace(/[^\d+]/g, '')}`} className="hover:text-brand-600">
                                        {site.phone}
                                    </a>
                                </ContactRow>
                            )}
                            {site.email && (
                                <ContactRow icon={Mail} label="Email">
                                    <a href={`mailto:${site.email}`} className="break-all hover:text-brand-600">
                                        {site.email}
                                    </a>
                                </ContactRow>
                            )}
                        </ul>
                        {page.whatsapp_enabled && site.phone && (
                            <Button external href={whatsappUrl(site.phone)} pill className="mt-6 w-full bg-[#25D366]! hover:bg-[#1ebe5b]!">
                                <MessageCircle className="h-4 w-4" /> Chat on WhatsApp
                            </Button>
                        )}
                    </div>

                    {page.hours.length > 0 && (
                        <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                            <h2 className="flex items-center gap-2 text-lg font-bold text-navy-900">
                                <Clock className="h-5 w-5 text-brand-600" /> Opening hours
                            </h2>
                            <dl className="mt-4 divide-y divide-slate-100">
                                {page.hours.map((row, index) => (
                                    <div key={index} className="flex items-center justify-between gap-4 py-3 text-sm">
                                        <dt className="font-medium text-navy-700">{row.days}</dt>
                                        <dd className={/closed/i.test(row.time ?? '') ? 'font-semibold text-brand-600' : 'text-right text-navy-900'}>
                                            {row.time || '—'}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </div>
                    )}
                </aside>

                {/* Message form */}
                <form onSubmit={submit} noValidate className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl sm:p-8 lg:col-span-3">
                    <h2 className="text-2xl font-bold text-navy-900">{page.form_title}</h2>
                    {page.form_text && <p className="mt-1 text-navy-600">{page.form_text}</p>}

                    {sent && (
                        <div className="mt-6 flex gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">
                            <CheckCircle2 className="h-5 w-5 shrink-0" />
                            <p>{page.success_message}</p>
                        </div>
                    )}

                    <div className="mt-6 grid gap-5 sm:grid-cols-2">
                        <TextInput
                            label="Full name"
                            value={data.name}
                            onChange={change('name')}
                            error={errors.name}
                            autoComplete="name"
                            maxLength={100}
                            required
                        />
                        <PhoneInput label="Phone number" value={data.phone} onChange={change('phone')} error={errors.phone} required />
                        <TextInput
                            label="Email (optional)"
                            type="email"
                            value={data.email}
                            onChange={change('email')}
                            error={errors.email}
                            autoComplete="email"
                            maxLength={150}
                            className="sm:col-span-2"
                        />
                        <TextInput
                            label="Subject"
                            value={data.subject}
                            onChange={change('subject')}
                            error={errors.subject}
                            placeholder="e.g. Scholarships for a master's in the UK"
                            maxLength={150}
                            required
                            className="sm:col-span-2"
                        />
                        <TextArea
                            label="Message"
                            value={data.message}
                            onChange={change('message')}
                            error={errors.message}
                            rows={6}
                            maxLength={3000}
                            placeholder="How can we help you?"
                            required
                            className="sm:col-span-2"
                        />
                    </div>

                    <RateLimitNotice message={errors.rate_limit} className="mt-6" />

                    <Button type="submit" size="lg" pill loading={processing} className="mt-6 w-full sm:w-auto">
                        <Send className="h-4 w-4" /> {page.form_button}
                    </Button>
                </form>
            </div>

            {page.map_enabled && site.address && (
                <section className="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
                    <div className="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <iframe
                            title="Office location"
                            src={`https://www.google.com/maps?q=${encodeURIComponent(site.address)}&output=embed`}
                            loading="lazy"
                            referrerPolicy="no-referrer-when-downgrade"
                            className="h-80 w-full sm:h-96"
                        />
                    </div>
                </section>
            )}

            {page.cta_enabled && <CallToAction />}
        </SiteLayout>
    );
}

function ContactRow({ icon: Icon, label, children }) {
    return (
        <li className="flex gap-3">
            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                <Icon className="h-5 w-5" />
            </span>
            <div className="min-w-0">
                <p className="text-xs font-medium tracking-wide text-navy-500 uppercase">{label}</p>
                <p className="font-medium text-navy-900">{children}</p>
            </div>
        </li>
    );
}
