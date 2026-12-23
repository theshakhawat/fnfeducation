import { cn } from '@/lib/utils';

const tones = {
    green: 'bg-brand-50 text-brand-700 ring-brand-600/20',
    gray: 'bg-slate-100 text-slate-600 ring-slate-500/20',
    red: 'bg-red-50 text-red-700 ring-red-600/20',
    amber: 'bg-amber-50 text-amber-700 ring-amber-600/20',
    blue: 'bg-sky-50 text-sky-700 ring-sky-600/20',
    purple: 'bg-violet-50 text-violet-700 ring-violet-600/20',
};

export const statusTone = {
    pending: 'amber',
    under_review: 'blue',
    accepted: 'green',
    rejected: 'red',
    withdrawn: 'gray',
};

export default function Badge({ tone = 'gray', className, children }) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset',
                tones[tone],
                className,
            )}
        >
            {children}
        </span>
    );
}

export function StatusBadge({ status, label }) {
    return <Badge tone={statusTone[status] ?? 'gray'}>{label ?? status}</Badge>;
}

export function ActiveBadge({ active, activeLabel = 'Active', inactiveLabel = 'Inactive' }) {
    return <Badge tone={active ? 'green' : 'gray'}>{active ? activeLabel : inactiveLabel}</Badge>;
}
