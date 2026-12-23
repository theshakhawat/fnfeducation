import { Link, useForm } from '@inertiajs/react';
import { Lock, Mail } from 'lucide-react';
import Button from '@/Components/Button';
import { TextInput } from '@/Components/Form';
import AuthLayout from '@/Layouts/AuthLayout';

export default function ResetPassword({ token, email }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post('/reset-password', { onFinish: () => reset('password', 'password_confirmation') });
    };

    return (
        <AuthLayout title="Reset password" heading="Choose a new password" subheading="After saving, log in with your new password.">
            <form onSubmit={submit} className="space-y-5" noValidate>
                <TextInput
                    label="Email address"
                    type="email"
                    icon={Mail}
                    value={data.email}
                    onChange={(e) => setData('email', e.target.value)}
                    error={errors.email}
                    autoComplete="username"
                    required
                />
                <TextInput
                    label="New password"
                    type="password"
                    icon={Lock}
                    value={data.password}
                    onChange={(e) => setData('password', e.target.value)}
                    error={errors.password}
                    hint="At least 8 characters, with letters and numbers."
                    autoComplete="new-password"
                    autoFocus
                    required
                />
                <TextInput
                    label="Confirm new password"
                    type="password"
                    icon={Lock}
                    value={data.password_confirmation}
                    onChange={(e) => setData('password_confirmation', e.target.value)}
                    error={errors.password_confirmation}
                    autoComplete="new-password"
                    required
                />
                <Button type="submit" size="lg" pill className="w-full" loading={processing}>
                    Save new password
                </Button>
                <Link href="/forgot-password" className="block text-center text-sm font-medium text-brand-600 hover:text-brand-700">
                    Request a new link
                </Link>
            </form>
        </AuthLayout>
    );
}
