import { useState } from 'react';
import { router } from '@inertiajs/react';
import { ArrowLeft, Mail, MailOpen, MessageCircle, Phone, Trash2 } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { ConfirmDialog } from '@/Components/Modal';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';
import { whatsappUrl } from '@/lib/consultations';
import { formatDate } from '@/lib/utils';

export default function MessageShow({ message }) {
    const [confirming, setConfirming] = useState(false);
    const [deleting, setDeleting] = useState(false);

    const destroy = () =>
        router.delete(`/admin/messages/${message.id}`, {
            onStart: () => setDeleting(true),
            onFinish: () => setDeleting(false),
        });

    const receivedAt = new Date(message.created_at).toLocaleString('en-GB', { dateStyle: 'long', timeStyle: 'short' });

    return (
        <AdminLayout title={`Message #${message.id}`}>
            <PageHeader
                title={message.subject}
                description={`From ${message.name} · ${formatDate(message.created_at)}`}
                actions={
                    <>
                        <Button href="/admin/messages" variant="secondary">
                            <ArrowLeft className="h-4 w-4" /> Back
                        </Button>
                        <Button variant="secondary" onClick={() => router.patch(`/admin/messages/${message.id}/unread`)}>
                            <MailOpen className="h-4 w-4" /> Mark as unread
                        </Button>
                        <Button variant="danger" onClick={() => setConfirming(true)}>
                            <Trash2 className="h-4 w-4" /> Delete
                        </Button>
                    </>
                }
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader title="Message" description={receivedAt} />
                    <CardBody>
                        <p className="text-sm leading-relaxed break-words whitespace-pre-line text-slate-700">{message.message}</p>
                    </CardBody>
                </Card>

                <Card>
                    <CardHeader title="Sender" />
                    <CardBody className="space-y-4">
                        <dl className="space-y-4">
                            <Detail label="Name" value={message.name} />
                            <Detail label="Phone" value={message.phone} />
                            <Detail label="Email" value={message.email} />
                        </dl>
                        <div className="grid gap-2 border-t border-slate-100 pt-4">
                            <Button href={`tel:${message.phone.replace(/[^\d+]/g, '')}`} external variant="secondary">
                                <Phone className="h-4 w-4" /> Call
                            </Button>
                            <Button external href={whatsappUrl(message.phone)} className="bg-[#25D366]! hover:bg-[#1ebe5b]!">
                                <MessageCircle className="h-4 w-4" /> WhatsApp
                            </Button>
                            {message.email && (
                                <Button external href={`mailto:${message.email}?subject=${encodeURIComponent(`Re: ${message.subject}`)}`} variant="soft">
                                    <Mail className="h-4 w-4" /> Reply by email
                                </Button>
                            )}
                        </div>
                    </CardBody>
                </Card>
            </div>

            <ConfirmDialog
                show={confirming}
                onClose={() => setConfirming(false)}
                onConfirm={destroy}
                processing={deleting}
                title="Delete message?"
                message="This message will be permanently deleted."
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
