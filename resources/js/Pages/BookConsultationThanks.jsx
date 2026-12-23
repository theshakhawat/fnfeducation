import { CalendarCheck2, CheckCircle2, Hourglass, Mail, MessageCircle } from 'lucide-react';
import Button from '@/Components/Button';
import SiteLayout from '@/Layouts/SiteLayout';

export default function BookConsultationThanks({ booking }) {
    const rows = [
        ['Reference', booking.reference],
        ['Name', booking.full_name],
        ['WhatsApp', booking.phone],
        ['Destination', booking.country],
        ...(booking.course ? [['Course', booking.course]] : []),
        ['Date', booking.date],
        ['Time', booking.time],
    ];

    const steps = [
        { icon: Hourglass, text: 'Your booking is pending. Our team will check that the time slot is free.' },
        booking.email
            ? { icon: Mail, text: `Once it is confirmed we will email you at ${booking.email} (please check your spam folder too).` }
            : { icon: MessageCircle, text: `Once it is confirmed we will let you know on WhatsApp at ${booking.phone}.` },
        { icon: CalendarCheck2, text: 'Come to our office on the confirmed date and time with your academic documents.' },
    ];

    return (
        <SiteLayout title="Consultation Request Submitted">
            <section className="bg-surface px-4 py-16 sm:py-24">
                <div className="mx-auto max-w-xl rounded-3xl border border-slate-200 bg-white p-6 text-center shadow-xl sm:p-10">
                    <span className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/50">
                        <CheckCircle2 className="h-9 w-9" />
                    </span>
                    <h1 className="mt-6 text-2xl font-bold text-navy-900 sm:text-3xl">Your consultation request is submitted!</h1>
                    <p className="mt-2 text-navy-600">
                        Thank you, {booking.full_name.split(' ')[0]}. Please wait a little while we confirm your time — it is not booked until we confirm it.
                    </p>
                    <span className="mt-4 inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">
                        <Hourglass className="h-3.5 w-3.5" /> Waiting for confirmation
                    </span>

                    <dl className="mt-8 divide-y divide-slate-100 rounded-2xl border border-slate-200 text-left text-sm">
                        {rows.map(([label, value]) => (
                            <div key={label} className="flex justify-between gap-4 px-4 py-3">
                                <dt className="text-navy-500">{label}</dt>
                                <dd className="text-right font-semibold break-words text-navy-900">{value || '—'}</dd>
                            </div>
                        ))}
                    </dl>

                    <div className="mt-8 text-left">
                        <h2 className="text-sm font-semibold text-navy-900">What happens next</h2>
                        <ol className="mt-3 space-y-3">
                            {steps.map(({ icon: Icon, text }, index) => (
                                <li key={index} className="flex gap-3 text-sm text-navy-600">
                                    <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600">
                                        <Icon className="h-3.5 w-3.5" />
                                    </span>
                                    <span className="pt-1">{text}</span>
                                </li>
                            ))}
                        </ol>
                    </div>

                    <div className="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center">
                        <Button href="/" pill size="lg">
                            Back to home
                        </Button>
                        <Button href="/courses" pill size="lg" variant="secondary">
                            <CalendarCheck2 className="h-4 w-4" /> Explore courses
                        </Button>
                    </div>
                </div>
            </section>
        </SiteLayout>
    );
}
