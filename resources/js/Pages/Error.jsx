import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, BookOpen, Clock, Compass, Home, LayoutDashboard, Lock, Mail, Phone, Plane, RefreshCw, ServerCrash, Wrench } from 'lucide-react';
import Button from '@/Components/Button';
import Logo from '@/Components/Logo';
import { cn, isExternalUrl } from '@/lib/utils';

/** What each error says and which illustration it uses. */
const errors = {
    403: {
        icon: Lock,
        title: 'Access denied',
        text: 'Sorry, you do not have permission to open this page.',
    },
    404: {
        icon: Plane,
        title: 'This page has flown abroad',
        text: 'We looked everywhere but could not find the page you are looking for. It may have been moved, renamed or never existed.',
    },
    419: {
        icon: Clock,
        title: 'Your session has expired',
        text: 'The page was open for too long. Please refresh the page and try again.',
    },
    429: {
        icon: Clock,
        title: 'Too many requests',
        text: 'You are going a little too fast. Please wait a minute and try again.',
    },
    500: {
        icon: ServerCrash,
        title: 'Something went wrong',
        text: 'An unexpected error happened on our side. Our team has been informed — please try again in a few minutes.',
    },
    503: {
        icon: Wrench,
        title: 'We will be right back',
        text: 'The website is down for a short maintenance. Please check back soon.',
    },
};

/**
 * Branded page for 403, 404, 419, 429, 500 and 503 errors. It only uses
 * shared props when they are present, so it still works when the database is down.
 */
export default function ErrorPage({ status, inAdmin = false }) {
    const { site } = usePage().props;
    const error = errors[status] ?? errors[500];
    const Icon = error.icon;
    const homeUrl = inAdmin ? '/admin' : '/';
    const suggestions = (site?.navigation ?? []).filter((item) => !isExternalUrl(item.url)).slice(0, 6);
    const showSuggestions = status === 404 && !inAdmin && suggestions.length > 0;

    const goBack = () => (window.history.length > 1 ? window.history.back() : window.location.assign(homeUrl));

    return (
        <div className={cn('flex min-h-screen flex-col', inAdmin ? 'bg-surface' : 'theme-site bg-white')}>
            <Head title={`${status} — ${error.title}`}>
                <meta name="robots" content="noindex" />
            </Head>

            <header className="mx-auto w-full max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                <Link href={homeUrl} aria-label="Home">
                    <Logo />
                </Link>
            </header>

            <main className="relative isolate flex flex-1 items-center overflow-hidden px-4 py-12 sm:px-6 lg:px-8">
                {/* Soft background shapes */}
                <div
                    className="absolute top-1/4 left-1/2 -z-10 h-[28rem] w-[28rem] -translate-x-1/2 rounded-full bg-brand-100/60 blur-3xl"
                    aria-hidden="true"
                />
                <div className="absolute right-0 bottom-0 -z-10 h-64 w-64 rounded-full bg-navy-100/60 blur-3xl" aria-hidden="true" />

                <div className="mx-auto w-full max-w-2xl text-center">
                    <div className="relative mx-auto w-fit">
                        <p className="text-[7rem] leading-none font-black tracking-tighter text-brand-600/10 select-none sm:text-[10rem]" aria-hidden="true">
                            {status}
                        </p>
                        <span className="absolute inset-0 flex items-center justify-center">
                            <span className="flex h-20 w-20 items-center justify-center rounded-3xl bg-brand-600 text-white shadow-xl shadow-brand-600/30 sm:h-24 sm:w-24">
                                <Icon className={cn('h-10 w-10 sm:h-12 sm:w-12', status === 404 && '-rotate-12')} strokeWidth={1.75} />
                            </span>
                        </span>
                    </div>

                    <p className="mt-6 text-sm font-semibold tracking-widest text-brand-600 uppercase">Error {status}</p>
                    <h1 className="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">{error.title}</h1>
                    <p className="mx-auto mt-4 max-w-lg text-base leading-relaxed text-navy-600 sm:text-lg">{error.text}</p>

                    <div className="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        {[419, 500, 503].includes(status) ? (
                            <Button size="lg" pill onClick={() => window.location.reload()}>
                                <RefreshCw className="h-4 w-4" /> {status === 419 ? 'Refresh the page' : 'Try again'}
                            </Button>
                        ) : (
                            <Button href={homeUrl} size="lg" pill>
                                {inAdmin ? <LayoutDashboard className="h-4 w-4" /> : <Home className="h-4 w-4" />}
                                {inAdmin ? 'Back to dashboard' : 'Go to homepage'}
                            </Button>
                        )}
                        <Button size="lg" pill variant="secondary" onClick={goBack}>
                            <ArrowLeft className="h-4 w-4" /> Go back
                        </Button>
                        {status === 404 && !inAdmin && (
                            <Button href="/courses" size="lg" pill variant="secondary">
                                <BookOpen className="h-4 w-4" /> Find a course
                            </Button>
                        )}
                    </div>

                    {showSuggestions && (
                        <div className="mt-12 rounded-2xl border border-slate-200 bg-white/80 p-6 text-left shadow-sm backdrop-blur">
                            <p className="flex items-center gap-2 text-sm font-semibold text-navy-900">
                                <Compass className="h-4 w-4 text-brand-600" /> Maybe you were looking for
                            </p>
                            <ul className="mt-4 grid gap-2 sm:grid-cols-2">
                                {suggestions.map((item) => (
                                    <li key={item.id}>
                                        <Link
                                            href={item.url}
                                            className="flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium text-navy-700 hover:bg-brand-50 hover:text-brand-700"
                                        >
                                            {item.label}
                                            <ArrowLeft className="h-4 w-4 rotate-180 opacity-50" />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {!inAdmin && (site?.phone || site?.email) && (
                        <p className="mt-10 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-sm text-navy-500">
                            <span>Need help?</span>
                            {site.phone && (
                                <a
                                    href={`tel:${site.phone.replace(/[^\d+]/g, '')}`}
                                    className="inline-flex items-center gap-1.5 font-medium text-navy-700 hover:text-brand-600"
                                >
                                    <Phone className="h-4 w-4" /> {site.phone}
                                </a>
                            )}
                            {site.email && (
                                <a href={`mailto:${site.email}`} className="inline-flex items-center gap-1.5 font-medium text-navy-700 hover:text-brand-600">
                                    <Mail className="h-4 w-4" /> {site.email}
                                </a>
                            )}
                        </p>
                    )}
                </div>
            </main>

            <footer className="px-4 py-6 text-center text-xs text-navy-400">
                © {new Date().getFullYear()} {site?.general?.site_name ?? 'FNF Education'}
            </footer>
        </div>
    );
}
