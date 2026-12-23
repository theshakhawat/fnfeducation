import { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { ArrowLeft, Mail, MessageCircle, Trash2 } from 'lucide-react';
import Badge from '@/Components/Badge';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { SelectInput, TextArea } from '@/Components/Form';
import { ConfirmDialog } from '@/Components/Modal';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';
import { consultationStatusTone, formatTime, whatsappUrl } from '@/lib/consultations';
import { formatDate } from '@/lib/utils';

export default function ConsultationShow({ consultation, statuses, levels, canEmail }) {
    const [confirming, setConfirming] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const statusLabel = Object.fromEntries(statuses.map((s) => [s.value, s.label]));
    const levelLabel = Object.fromEntries(levels.map((l) => [l.value, l.label]));

    const { data, setData, put, processing, errors, isDirty } = useForm({
        status: consultation.status,
        admin_note: consultation.admin_note ?? '',
        student_message: '',
    });

    // Confirming a pending (or cancelled) booking emails the student.
    const confirmingNow = data.status === 'confirmed' && consultation.status !== 'confirmed';

    const submit = (e) => {
        e.preventDefault();
        put(`/admin/consultations/${consultation.id}`, {
            preserveScroll: true,
            onSuccess: () => setData('student_message', ''),
        });
    };

    const destroy = () =>
        router.delete(`/admin/consultations/${consultation.id}`, {
            onStart: () => setDeleting(true),
            onFinish: () => setDeleting(false),
        });

    return (
        <AdminLayout title={`Consultation #${consultation.id}`}>
            <PageHeader
                title={consultation.full_name}
                description={`Booked on ${formatDate(consultation.created_at)}`}
                actions={
                    <>
                        <Button href="/admin/consultations" variant="secondary">
                            <ArrowLeft className="h-4 w-4" /> Back
                        </Button>
                        <Button external href={whatsappUrl(consultation.phone)} className="bg-[#25D366]! hover:bg-[#1ebe5b]!">
                            <MessageCircle className="h-4 w-4" /> WhatsApp
                        </Button>
                        <Button variant="danger" onClick={() => setConfirming(true)}>
                            <Trash2 className="h-4 w-4" /> Delete
                        </Button>
                    </>
                }
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader
                            title="Visit"
                            action={<Badge tone={consultationStatusTone[consultation.status]}>{statusLabel[consultation.status]}</Badge>}
                        />
                        <CardBody>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail
                                    label="Date"
                                    value={formatDate(consultation.preferred_date, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}
                                />
                                <Detail label="Time" value={formatTime(consultation.preferred_time)} />
                            </dl>
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Contact" />
                        <CardBody>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail label="Full name" value={consultation.full_name} />
                                <Detail label="WhatsApp" value={consultation.phone} />
                                <Detail label="Email" value={consultation.email} />
                            </dl>
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Study profile" />
                        <CardBody>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail
                                    label="Selected course"
                                    value={
                                        consultation.course ? `${consultation.course.title} — ${consultation.course.university?.name}` : 'No specific course'
                                    }
                                />
                                <Detail label="Preferred destination" value={consultation.country?.name} />
                                <Detail label="Study level" value={levelLabel[consultation.study_level]} />
                                <Detail label="Last education" value={consultation.last_education} />
                                <Detail label="Result" value={consultation.result} />
                                <Detail label="IELTS" value={consultation.has_ielts ? `Yes — ${consultation.ielts_score}` : 'Not taken'} />
                            </dl>
                        </CardBody>
                    </Card>
                </div>

                <form onSubmit={submit}>
                    <Card>
                        <CardHeader title="Manage booking" description="Update the status and keep internal notes." />
                        <CardBody className="space-y-5">
                            <SelectInput
                                label="Status"
                                value={data.status}
                                onChange={(e) => setData('status', e.target.value)}
                                options={statuses}
                                error={errors.status}
                                required
                            />
                            <TextArea
                                label="Admin note"
                                value={data.admin_note}
                                onChange={(e) => setData('admin_note', e.target.value)}
                                error={errors.admin_note}
                                rows={5}
                                placeholder="Visible to admins only"
                            />
                            {confirmingNow && (
                                <div className="space-y-3 rounded-xl border border-sky-200 bg-sky-50/60 p-4">
                                    <p className="flex items-start gap-2 text-sm text-sky-900">
                                        <Mail className="mt-0.5 h-4 w-4 shrink-0" />
                                        {!consultation.email
                                            ? 'This booking has no email address, so no email will be sent. Confirm the visit on WhatsApp.'
                                            : canEmail
                                              ? `A confirmation email with the date, time and office address will be sent to ${consultation.email}.`
                                              : 'No email will be sent: set up Mail Settings first. Confirm the visit on WhatsApp.'}
                                    </p>
                                    {consultation.email && canEmail && (
                                        <TextArea
                                            label="Message to the student (optional)"
                                            value={data.student_message}
                                            onChange={(e) => setData('student_message', e.target.value)}
                                            error={errors.student_message}
                                            rows={3}
                                            maxLength={2000}
                                            placeholder="e.g. Please ask for Mr. Karim at the front desk."
                                            hint="Added to the email. Not saved."
                                        />
                                    )}
                                </div>
                            )}
                            <Button type="submit" className="w-full" loading={processing} disabled={!isDirty}>
                                {confirmingNow && consultation.email && canEmail ? 'Confirm & send email' : 'Save changes'}
                            </Button>
                        </CardBody>
                    </Card>
                </form>
            </div>

            <ConfirmDialog
                show={confirming}
                onClose={() => setConfirming(false)}
                onConfirm={destroy}
                processing={deleting}
                title="Delete consultation?"
                message="This booking will be permanently deleted."
            />
        </AdminLayout>
    );
}

function Detail({ label, value }) {
    return (
        <div>
            <dt className="text-xs font-medium tracking-wide text-slate-500 uppercase">{label}</dt>
            <dd className="mt-1 text-sm break-words text-slate-800">{value || '—'}</dd>
        </div>
    );
}
