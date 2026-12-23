import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Mail } from 'lucide-react';
import Button from '@/Components/Button';
import { TextInput } from '@/Components/Form';
import AuthLayout from '@/Layouts/AuthLayout';

export default function ForgotPassword() {
    const { data, setData, post, processing, errors, wasSuccessful } = useForm({ email: '' });

    const submit = (e) => {
        e.preventDefault();
        post('/forgot-password');
    };

    return (
        <AuthLayout title="Forgot password" heading="Forgot your password?" subheading="Enter your admin email address and we will send you a link to choose a new password.">
            <form onSubmit={submit} className="space-y-5" noValidate>
                {wasSuccessful && (
                    <p role="status" className="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                        If an active account uses this email address, a reset link is on its way. Check your spam folder too. You can ask for another link after one minute.
                    </p>
                )}
                <TextInput
                    label="Email address"
                    type="email"
                    icon={Mail}
                    value={data.email}
                    onChange={(e) => setData('email', e.target.value)}
                    error={errors.email}
                    autoComplete="username"
                    autoFocus
                    required
                />
                <Button type="submit" size="lg" pill className="w-full" loading={processing}>
                    Send reset link
                </Button>
                <Link href="/login" className="flex items-center justify-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700">
                    <ArrowLeft className="h-4 w-4" />
                    Back to login
                </Link>
            </form>
        </AuthLayout>
    );
}
