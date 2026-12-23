import { useState } from 'react';
import { useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, Eye, EyeOff, Info, KeyRound, Send, ServerCog } from 'lucide-react';
import Badge from '@/Components/Badge';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { Field, fieldClasses, SelectInput, TextInput, Toggle } from '@/Components/Form';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';
import { cn } from '@/lib/utils';

/** One click fills the server, port and encryption of common email providers. */
const providers = [
    {
        name: 'Gmail',
        host: 'smtp.gmail.com',
        port: 587,
        encryption: 'tls',
        note: 'Use an App Password (Google Account → Security → App passwords), not your normal password.',
    },
    { name: 'Outlook / Microsoft 365', host: 'smtp.office365.com', port: 587, encryption: 'tls' },
    { name: 'Zoho Mail', host: 'smtp.zoho.com', port: 465, encryption: 'ssl' },
    { name: 'Hostinger', host: 'smtp.hostinger.com', port: 465, encryption: 'ssl' },
    { name: 'cPanel hosting', host: 'mail.yourdomain.com', port: 465, encryption: 'ssl', note: 'Replace "yourdomain.com" with your own domain.' },
    { name: 'Mailtrap (testing)', host: 'sandbox.smtp.mailtrap.io', port: 2525, encryption: 'tls' },
];

export default function MailSettingsEdit({ settings, hasPassword, configured, mailers, encryptions, recipients }) {
    const { auth } = usePage().props;
    const [showPassword, setShowPassword] = useState(false);
    const [providerNote, setProviderNote] = useState(null);

    const { data, setData, put, processing, errors } = useForm({
        mail_mailer: settings.mail_mailer,
        mail_host: settings.mail_host ?? '',
        mail_port: settings.mail_port ?? 587,
        mail_encryption: settings.mail_encryption ?? 'tls',
        mail_username: settings.mail_username ?? '',
        mail_password: '',
        remove_password: false,
        mail_from_address: settings.mail_from_address ?? '',
        mail_from_name: settings.mail_from_name ?? '',
        mail_notify_bookings: settings.mail_notify_bookings,
        mail_notify_messages: settings.mail_notify_messages,
    });

    const testForm = useForm({ test_email: auth.user?.email ?? '' });

    const isSmtp = data.mail_mailer === 'smtp';

    const submit = (e) => {
        e.preventDefault();
        put('/admin/mail-settings', {
            preserveScroll: true,
            onSuccess: () => setData((values) => ({ ...values, mail_password: '', remove_password: false })),
        });
    };

    const sendTest = (e) => {
        e.preventDefault();
        testForm.post('/admin/mail-settings/test', { preserveScroll: true });
    };

    const applyProvider = (provider) => {
        setData((values) => ({ ...values, mail_host: provider.host, mail_port: provider.port, mail_encryption: provider.encryption }));
        setProviderNote(provider.note ?? null);
    };

    return (
        <AdminLayout title="Mail Settings">
            <PageHeader
                title="Mail Settings"
                description="The email server the website uses to send emails. No need to edit the .env file."
                actions={
                    configured ? (
                        <Badge tone="green">
                            <CheckCircle2 className="mr-1 h-3.5 w-3.5" /> Using these settings
                        </Badge>
                    ) : (
                        <Badge tone="amber">Not saved yet — using the .env file</Badge>
                    )
                }
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <form onSubmit={submit} className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader title="Mail server" description="Where emails are sent from. You get these details from your email or hosting provider." />
                        <CardBody className="space-y-5">
                            <SelectInput
                                label="Mailer"
                                value={data.mail_mailer}
                                onChange={(e) => setData('mail_mailer', e.target.value)}
                                options={mailers}
                                error={errors.mail_mailer}
                                required
                            />

                            {isSmtp ? (
                                <>
                                    <div>
                                        <p className="mb-2 text-xs font-medium text-slate-500">Quick setup — fill the server details for:</p>
                                        <div className="flex flex-wrap gap-2">
                                            {providers.map((provider) => (
                                                <button
                                                    key={provider.name}
                                                    type="button"
                                                    onClick={() => applyProvider(provider)}
                                                    className={cn(
                                                        'rounded-full px-3 py-1 text-xs font-medium ring-1 transition',
                                                        data.mail_host === provider.host
                                                            ? 'bg-brand-600 text-white ring-brand-600'
                                                            : 'bg-white text-slate-600 ring-slate-200 hover:bg-brand-50 hover:text-brand-700',
                                                    )}
                                                >
                                                    {provider.name}
                                                </button>
                                            ))}
                                        </div>
                                        {providerNote && (
                                            <p className="mt-3 flex gap-2 rounded-lg bg-sky-50 p-3 text-xs text-sky-800">
                                                <Info className="h-4 w-4 shrink-0" /> {providerNote}
                                            </p>
                                        )}
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-6">
                                        <TextInput
                                            label="SMTP host"
                                            value={data.mail_host}
                                            onChange={(e) => setData('mail_host', e.target.value)}
                                            error={errors.mail_host}
                                            placeholder="smtp.gmail.com"
                                            icon={ServerCog}
                                            autoComplete="off"
                                            required
                                            className="sm:col-span-4"
                                        />
                                        <TextInput
                                            label="Port"
                                            type="number"
                                            min={1}
                                            max={65535}
                                            value={data.mail_port}
                                            onChange={(e) => setData('mail_port', e.target.value)}
                                            error={errors.mail_port}
                                            required
                                            className="sm:col-span-2"
                                        />
                                        <SelectInput
                                            label="Encryption"
                                            value={data.mail_encryption}
                                            onChange={(e) => setData('mail_encryption', e.target.value)}
                                            options={encryptions}
                                            error={errors.mail_encryption}
                                            required
                                            className="sm:col-span-6"
                                        />
                                        <TextInput
                                            label="Username"
                                            value={data.mail_username}
                                            onChange={(e) => setData('mail_username', e.target.value)}
                                            error={errors.mail_username}
                                            placeholder="Usually your full email address"
                                            autoComplete="off"
                                            className="sm:col-span-3"
                                        />
                                        <div className="sm:col-span-3">
                                            <Field
                                                label="Password"
                                                id="mail-password"
                                                error={errors.mail_password}
                                                hint={hasPassword && !data.remove_password ? 'Leave empty to keep the saved password.' : undefined}
                                            >
                                                <div className="relative">
                                                    <KeyRound className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                                    <input
                                                        id="mail-password"
                                                        type={showPassword ? 'text' : 'password'}
                                                        value={data.mail_password}
                                                        onChange={(e) =>
                                                            setData((values) => ({ ...values, mail_password: e.target.value, remove_password: false }))
                                                        }
                                                        placeholder={hasPassword ? '•••••••• (saved)' : ''}
                                                        autoComplete="new-password"
                                                        disabled={data.remove_password}
                                                        aria-invalid={!!errors.mail_password}
                                                        className={fieldClasses(errors.mail_password, 'h-10 pr-10 pl-9')}
                                                    />
                                                    <button
                                                        type="button"
                                                        onClick={() => setShowPassword((value) => !value)}
                                                        className="absolute top-1/2 right-2 -translate-y-1/2 rounded p-1 text-slate-400 hover:text-slate-600"
                                                        aria-label={showPassword ? 'Hide password' : 'Show password'}
                                                    >
                                                        {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                                                    </button>
                                                </div>
                                            </Field>
                                            {hasPassword && (
                                                <label className="mt-2 flex items-center gap-2 text-xs text-slate-600">
                                                    <input
                                                        type="checkbox"
                                                        checked={data.remove_password}
                                                        onChange={(e) =>
                                                            setData((values) => ({ ...values, remove_password: e.target.checked, mail_password: '' }))
                                                        }
                                                        className="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                                    />
                                                    Remove the saved password
                                                </label>
                                            )}
                                        </div>
                                    </div>
                                </>
                            ) : (
                                <p className="flex gap-2 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                                    <Info className="h-4 w-4 shrink-0 text-slate-400" />
                                    {data.mail_mailer === 'log'
                                        ? 'Emails are not sent. They are written to storage/logs/laravel.log, which is useful while testing.'
                                        : 'Emails are sent by the web server’s sendmail program. Your hosting must support it.'}
                                </p>
                            )}
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Sender" description="The name and address people see in the “From” line." />
                        <CardBody className="grid gap-5 sm:grid-cols-2">
                            <TextInput
                                label="Sender email"
                                type="email"
                                value={data.mail_from_address}
                                onChange={(e) => setData('mail_from_address', e.target.value)}
                                error={errors.mail_from_address}
                                placeholder="info@fnfeducation.com"
                                hint={isSmtp ? 'Most servers only allow the address of the account above.' : undefined}
                                required
                            />
                            <TextInput
                                label="Sender name"
                                value={data.mail_from_name}
                                onChange={(e) => setData('mail_from_name', e.target.value)}
                                error={errors.mail_from_name}
                                placeholder="FNF Education"
                                required
                            />
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Email alerts" description="Also email the admins when something new arrives (they always see it under the bell)." />
                        <CardBody className="space-y-5">
                            <Toggle
                                label="New consultation bookings"
                                description="Email the admins when a student books a consultation."
                                checked={data.mail_notify_bookings}
                                onChange={(value) => setData('mail_notify_bookings', value)}
                                error={errors.mail_notify_bookings}
                            />
                            <Toggle
                                label="New contact messages"
                                description="Email the admins when someone sends a message from the Contact Us page. Replying goes to the sender."
                                checked={data.mail_notify_messages}
                                onChange={(value) => setData('mail_notify_messages', value)}
                                error={errors.mail_notify_messages}
                            />
                            {recipients.length > 0 && (
                                <div className="rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                                    <p className="font-medium text-slate-700">Alerts go to every active admin:</p>
                                    <ul className="mt-1 space-y-0.5">
                                        {recipients.map((admin) => (
                                            <li key={admin.email} className="break-all">
                                                {admin.name} — {admin.email}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </CardBody>
                    </Card>

                    <div className="sticky bottom-0 z-10 -mx-4 flex justify-end border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-xl sm:border sm:shadow-sm">
                        <Button type="submit" size="lg" loading={processing} className="w-full sm:w-auto">
                            Save mail settings
                        </Button>
                    </div>
                </form>

                <div className="space-y-6">
                    <form onSubmit={sendTest}>
                        <Card>
                            <CardHeader title="Send a test email" description="Save your changes first, then check that emails really arrive." />
                            <CardBody className="space-y-4">
                                <TextInput
                                    label="Send to"
                                    type="email"
                                    value={testForm.data.test_email}
                                    onChange={(e) => testForm.setData('test_email', e.target.value)}
                                    error={testForm.errors.test_email}
                                    required
                                />
                                <Button type="submit" variant="soft" className="w-full" loading={testForm.processing}>
                                    <Send className="h-4 w-4" /> Send test email
                                </Button>
                                <p className="text-xs text-slate-500">If it fails, the mail server’s answer is shown at the top of the page.</p>
                            </CardBody>
                        </Card>
                    </form>

                    <Card>
                        <CardHeader title="Tips" />
                        <CardBody className="space-y-3 text-sm text-slate-600">
                            <p>
                                <strong className="text-slate-800">Port 587</strong> goes with <strong className="text-slate-800">TLS</strong>, and{' '}
                                <strong className="text-slate-800">port 465</strong> with <strong className="text-slate-800">SSL</strong>.
                            </p>
                            <p>
                                <strong className="text-slate-800">Gmail</strong> needs 2-step verification and an App Password.
                            </p>
                            <p>The password is stored encrypted and is never shown again.</p>
                        </CardBody>
                    </Card>
                </div>
            </div>
        </AdminLayout>
    );
}
