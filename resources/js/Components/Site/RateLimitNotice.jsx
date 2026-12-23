import { Clock } from 'lucide-react';
import { cn } from '@/lib/utils';

/** Shown on a public form when the visitor has sent too many submissions. */
export default function RateLimitNotice({ message, className }) {
    if (!message) return null;

    return (
        <div role="alert" className={cn('flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900', className)}>
            <Clock className="h-5 w-5 shrink-0 text-amber-600" />
            <p>{message}</p>
        </div>
    );
}
