import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export default function StatCard({ label, value, icon: Icon, href, tone = 'brand' }) {
    const tones = {
        brand: 'bg-brand-50 text-brand-600',
        sky: 'bg-sky-50 text-sky-600',
        amber: 'bg-amber-50 text-amber-600',
        violet: 'bg-violet-50 text-violet-600',
        rose: 'bg-rose-50 text-rose-600',
    };

    const content = (
        <>
            <div className="min-w-0">
                <p className="truncate text-sm font-medium text-slate-500">{label}</p>
                <p className="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{Number(value).toLocaleString()}</p>
            </div>
            <span className={cn('flex h-11 w-11 shrink-0 items-center justify-center rounded-xl', tones[tone])}>
                <Icon className="h-5 w-5" />
            </span>
        </>
    );

    const classes =
        'flex items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm transition sm:p-5';

    return href ? (
        <Link href={href} className={cn(classes, 'hover:border-brand-300 hover:shadow-md')}>
            {content}
        </Link>
    ) : (
        <div className={classes}>{content}</div>
    );
}
