import { useState } from 'react';
import { usePage } from '@inertiajs/react';
import { GraduationCap } from 'lucide-react';
import { cn } from '@/lib/utils';

export default function Logo({ light = false, className }) {
    const { site } = usePage().props;
    const [failed, setFailed] = useState(false);
    const general = site?.general ?? {};
    const name = general.site_name || 'FNF Education';
    const tagline = general.site_tagline ?? 'Study Abroad Experts';
    const hasLogo = site?.assets?.logo && !failed;
    // Without a logo image the name is always shown, so the brand is never empty.
    const showName = general.logo_show_name !== false || !hasLogo;

    return (
        <span className={cn('inline-flex items-center gap-2.5', className)}>
            {hasLogo ? (
                <span
                    className={cn(
                        'flex h-10 shrink-0 items-center justify-center',
                        showName ? 'w-10' : 'max-w-48',
                        light && 'rounded-xl bg-white p-1 shadow-sm',
                    )}
                >
                    <img
                        src={site.assets.logo}
                        alt={showName ? '' : name}
                        onError={() => setFailed(true)}
                        className={cn('h-full object-contain', showName ? 'w-full' : 'w-auto')}
                    />
                </span>
            ) : (
                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-brand-400 to-brand-600 text-white shadow-sm">
                    <GraduationCap className="h-5 w-5" />
                </span>
            )}
            {showName && (
                <span className="leading-tight">
                    <span className={cn('block text-base font-bold tracking-tight', light ? 'text-white' : 'text-slate-900')}>{name}</span>
                    {tagline && <span className={cn('block text-[11px] font-medium', light ? 'text-brand-300' : 'text-brand-600')}>{tagline}</span>}
                </span>
            )}
        </span>
    );
}
