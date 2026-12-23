import { useForm } from '@inertiajs/react';
import { Clock, Mail, Phone, Plus, Trash2 } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { InputError, PhoneInput, TextInput, Toggle } from '@/Components/Form';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';

export default function SettingsEdit({ settings, maxExtraPhones }) {
    const { data, setData, put, processing, errors, clearErrors } = useForm({
        topbar_enabled: settings.topbar_enabled,
        topbar_note: settings.topbar_note ?? '',
        topbar_note_url: settings.topbar_note_url ?? '',
        phone: settings.phone ?? '',
        extra_phones: settings.extra_phones ?? [],
        email: settings.email ?? '',
        address: settings.address ?? '',
        office_hours: settings.office_hours ?? '',
    });

    /** Row errors are keyed by position, so they are cleared whenever the list changes. */
    const setExtraPhones = (phones) => {
        const phoneErrors = Object.keys(errors).filter((key) => key.startsWith('extra_phones'));
        if (phoneErrors.length) clearErrors(...phoneErrors);
        setData('extra_phones', phones);
    };

    const submit = (e) => {
        e.preventDefault();
        put('/admin/settings', { preserveScroll: true });
    };

    return (
        <AdminLayout title="Site Settings">
            <PageHeader title="Site Settings" description="The top bar and the contact details shown across the website." />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader title="Top bar" description="The thin dark bar above the website menu." />
                        <CardBody className="space-y-5">
                            <Toggle
                                label="Show top bar"
                                description="Shows the note, phone, email and office hours above the menu. On phones only the note is shown."
                                checked={data.topbar_enabled}
                                onChange={(value) => setData('topbar_enabled', value)}
                                error={errors.topbar_enabled}
                            />
                            <TextInput
                                label="Top bar note"
                                value={data.topbar_note}
                                onChange={(e) => setData('topbar_note', e.target.value)}
                                error={errors.topbar_note}
                                maxLength={120}
                                placeholder="A sister concern of FNF Tourism"
                                hint="Shown on the left of the top bar. Leave empty to hide it."
                            />
                            <TextInput
                                label="Top bar note link"
                                type="url"
                                value={data.topbar_note_url}
                                onChange={(e) => setData('topbar_note_url', e.target.value)}
                                error={errors.topbar_note_url}
                                maxLength={255}
                                placeholder="https://fnftourism.com/"
                                hint="Clicking the note opens this page in a new tab. Leave empty for plain text."
                            />

                            {/* Live preview of the bar */}
                            <div className={data.topbar_enabled ? '' : 'opacity-40'}>
                                <p className="mb-1.5 text-xs font-medium text-slate-500">Preview</p>
                                <div className="flex flex-wrap items-center justify-between gap-x-5 gap-y-1 rounded-lg bg-[#0b1220] px-4 py-2.5 text-xs text-slate-200">
                                    {data.topbar_note && <span className="font-medium text-white">{data.topbar_note}</span>}
                                    <div className="flex flex-wrap items-center gap-x-5 gap-y-1">
                                        <span className="inline-flex items-center gap-1.5">
                                            <Phone className="h-3.5 w-3.5" /> {data.phone || '—'}
                                        </span>
                                        <span className="inline-flex items-center gap-1.5 break-all">
                                            <Mail className="h-3.5 w-3.5 shrink-0" /> {data.email || '—'}
                                        </span>
                                    </div>
                                    <span className="inline-flex items-center gap-1.5 text-slate-400">
                                        <Clock className="h-3.5 w-3.5" /> {data.office_hours || '—'}
                                    </span>
                                </div>
                            </div>
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Contact details" description="Used in the top bar, footer, About page and booking page." />
                        <CardBody className="grid gap-5 sm:grid-cols-2">
                            <PhoneInput
                                label="Main phone / WhatsApp"
                                hint="Used in the top bar and for the WhatsApp button."
                                value={data.phone}
                                onChange={(phone) => setData('phone', phone)}
                                error={errors.phone}
                                required
                            />
                            <TextInput
                                label="Email"
                                type="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                error={errors.email}
                                required
                            />
                            <TextInput
                                label="Office hours"
                                value={data.office_hours}
                                onChange={(e) => setData('office_hours', e.target.value)}
                                error={errors.office_hours}
                                placeholder="Sat – Thu, 10:00 AM – 7:00 PM"
                                required
                            />
                            <TextInput
                                label="Office address"
                                value={data.address}
                                onChange={(e) => setData('address', e.target.value)}
                                error={errors.address}
                                hint="Also used for the map on the About page."
                                required
                            />
                            <div className="space-y-3 border-t border-slate-100 pt-5 sm:col-span-2">
                                <div>
                                    <p className="text-sm font-medium text-slate-700">More phone numbers</p>
                                    <p className="mt-0.5 text-xs text-slate-500">Shown in the website footer under the main number. You can add up to {maxExtraPhones}.</p>
                                </div>
                                {data.extra_phones.map((phone, index) => (
                                    <div key={index} className="flex items-start gap-2">
                                        <PhoneInput
                                            aria-label={`Extra phone number ${index + 1}`}
                                            className="flex-1 sm:max-w-xs"
                                            hint={null}
                                            value={phone}
                                            onChange={(value) => setExtraPhones(data.extra_phones.map((current, i) => (i === index ? value : current)))}
                                            error={errors[`extra_phones.${index}`]}
                                            required
                                        />
                                        <button
                                            type="button"
                                            onClick={() => setExtraPhones(data.extra_phones.filter((_, i) => i !== index))}
                                            className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600"
                                            aria-label={`Remove extra phone number ${index + 1}`}
                                        >
                                            <Trash2 className="h-4 w-4" />
                                        </button>
                                    </div>
                                ))}
                                <InputError message={errors.extra_phones} />
                                {data.extra_phones.length < maxExtraPhones && (
                                    <button
                                        type="button"
                                        onClick={() => setExtraPhones([...data.extra_phones, ''])}
                                        className="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand-800"
                                    >
                                        <Plus className="h-4 w-4" /> Add phone number
                                    </button>
                                )}
                            </div>
                        </CardBody>
                    </Card>
                </div>

                <div>
                    <Button type="submit" size="lg" className="w-full lg:sticky lg:top-24" loading={processing}>
                        Save settings
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}
