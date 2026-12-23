import { Link, useForm } from '@inertiajs/react';
import { Lock, Mail } from 'lucide-react';
import Button from '@/Components/Button';
import { TextInput } from '@/Components/Form';
import AuthLayout from '@/Layouts/AuthLayout';

export default function Login() {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e) => {
        e.preventDefault();
        post('/login', { onFinish: () => reset('password') });
    };

    return (
        <AuthLayout title="Log in" heading="Admin login" subheading="Sign in to manage the FNF Education website.">
            <form onSubmit={submit} className="space-y-5" noValidate>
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
                <TextInput
                    label="Password"
                    type="password"
                    icon={Lock}
                    value={data.password}
                    onChange={(e) => setData('password', e.target.value)}
                    error={errors.password}
                    autoComplete="current-password"
                    required
                />
                <div className="flex items-center justify-between gap-4">
                    <label className="flex items-center gap-2 text-sm text-slate-600">
                        <input
                            type="checkbox"
                            checked={data.remember}
                            onChange={(e) => setData('remember', e.target.checked)}
                            className="h-4 w-4 rounded border-slate-300 text-brand-600 accent-brand-600 focus:ring-brand-500"
                        />
                        Remember me
                    </label>
                    <Link href="/forgot-password" className="text-sm font-medium text-brand-600 hover:text-brand-700">
                        Forgot password?
                    </Link>
                </div>
                <Button type="submit" size="lg" pill className="w-full" loading={processing}>
                    Log in
                </Button>
            </form>
        </AuthLayout>
    );
}
