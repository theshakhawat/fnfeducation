import { Head, Link, usePage } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import Logo from '@/Components/Logo';
import Toast from '@/Components/Toast';

const highlights = ['Free one-to-one counselling', 'Top universities in popular study destinations', 'End-to-end application & visa support'];

export default function AuthLayout({ title, heading, subheading, children }) {
    const { site } = usePage().props;

    return (
        <div className="theme-site flex min-h-screen bg-white">
            <Head title={title} />
            <Toast />

            {/* Brand panel (desktop only) */}
            <div className="relative isolate hidden w-1/2 overflow-hidden bg-navy-950 lg:flex lg:flex-col lg:justify-between lg:p-12">
                <img src={site.assets.graduates} alt="" className="absolute inset-0 -z-10 h-full w-full object-cover" />
                <div className="absolute inset-0 -z-10 bg-linear-to-br from-navy-950/95 via-navy-950/85 to-navy-900/60" />

                <Link href="/" className="relative">
                    <Logo light />
                </Link>

                <div className="relative max-w-md">
                    <h2 className="text-4xl leading-tight font-bold text-white">Your journey to a world-class education starts here.</h2>
                    <ul className="mt-8 space-y-4">
                        {highlights.map((item) => (
                            <li key={item} className="flex items-center gap-3 text-navy-100">
                                <CheckCircle2 className="h-5 w-5 shrink-0 text-brand-500" />
                                {item}
                            </li>
                        ))}
                    </ul>
                </div>

                <p className="relative text-sm text-navy-300">
                    © {new Date().getFullYear()} {site?.general?.site_name ?? 'FNF Education'}
                </p>
            </div>

            {/* Form panel */}
            <div className="flex w-full flex-col items-center justify-center bg-linear-to-b from-navy-50 to-white px-4 py-10 sm:px-6 lg:w-1/2 lg:bg-none">
                <div className="w-full max-w-md">
                    <Link href="/" className="mb-8 flex justify-center lg:hidden">
                        <Logo />
                    </Link>
                    <div className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xl shadow-brand-900/5 sm:p-8 lg:border-0 lg:shadow-none">
                        <h1 className="text-2xl font-bold tracking-tight text-slate-900">{heading}</h1>
                        {subheading && <p className="mt-1.5 text-sm text-slate-500">{subheading}</p>}
                        <div className="mt-7">{children}</div>
                    </div>
                </div>
            </div>
        </div>
    );
}
