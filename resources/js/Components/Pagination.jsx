import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * Works with a Laravel LengthAwarePaginator serialized by Inertia.
 * `onVisit(url)` replaces the normal page visit, e.g. to reload only the list.
 */
export default function Pagination({ meta, onVisit }) {
    if (!meta || meta.last_page <= 1) {
        return meta?.total ? (
            <div className="border-t border-slate-100 px-4 py-3 sm:px-6">
                <Summary meta={meta} />
            </div>
        ) : null;
    }

    const links = meta.links.slice(1, -1);

    return (
        <div className="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row sm:px-6">
            <Summary meta={meta} />
            <nav className="flex items-center gap-1" aria-label="Pagination">
                <PageLink onVisit={onVisit} url={meta.prev_page_url} label={<ChevronLeft className="h-4 w-4" />} aria-label="Previous page" />
                {/* Numbered links are hidden on phones to avoid overflow */}
                <div className="hidden items-center gap-1 sm:flex">
                    {links.map((link, index) => (
                        <PageLink key={`${link.label}-${index}`} onVisit={onVisit} url={link.url} label={link.label} active={link.active} />
                    ))}
                </div>
                <span className="px-2 text-sm text-slate-600 sm:hidden">
                    {meta.current_page} / {meta.last_page}
                </span>
                <PageLink onVisit={onVisit} url={meta.next_page_url} label={<ChevronRight className="h-4 w-4" />} aria-label="Next page" />
            </nav>
        </div>
    );
}

function Summary({ meta }) {
    return (
        <p className="text-sm text-slate-500">
            Showing <span className="font-medium text-slate-700">{meta.from ?? 0}</span>–
            <span className="font-medium text-slate-700">{meta.to ?? 0}</span> of{' '}
            <span className="font-medium text-slate-700">{meta.total}</span>
        </p>
    );
}

function PageLink({ url, label, active, onVisit, ...props }) {
    const classes = cn(
        'flex h-9 min-w-9 items-center justify-center rounded-lg px-2 text-sm font-medium transition',
        active ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-brand-50 hover:text-brand-700',
        !url && 'pointer-events-none opacity-40',
    );

    if (!url) {
        return (
            <span className={classes} {...props}>
                {label}
            </span>
        );
    }

    if (onVisit) {
        return (
            <button type="button" onClick={() => onVisit(url)} aria-current={active ? 'page' : undefined} className={classes} {...props}>
                {label}
            </button>
        );
    }

    return (
        <Link href={url} preserveScroll className={classes} {...props}>
            {label}
        </Link>
    );
}
