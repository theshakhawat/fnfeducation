import { useEffect, useRef, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { CheckCircle2, X, XCircle } from 'lucide-react';
import { cn } from '@/lib/utils';

/** Shows session flash messages (success / error) after every Inertia response. */
export default function Toast() {
    const page = usePage();
    const [toasts, setToasts] = useState([]);
    const counter = useRef(0);

    const push = (data) => {
        const next = [];
        if (data?.success) next.push({ type: 'success', message: data.success });
        if (data?.error) next.push({ type: 'error', message: data.error });
        if (!next.length) return;

        setToasts((current) => [...current, ...next.map((toast) => ({ ...toast, id: ++counter.current }))]);
    };

    // Runs once per response that sends flash messages. Partial reloads (polling, deferred
    // props) keep the old flash object, so they do not show the same message again.
    useEffect(() => push(page.props.flash), [page.props.flash]); // eslint-disable-line react-hooks/exhaustive-deps

    const dismiss = (id) => setToasts((current) => current.filter((toast) => toast.id !== id));

    return (
        <div className="pointer-events-none fixed inset-x-0 top-3 z-[70] flex flex-col items-center gap-2 px-3 sm:top-5 sm:right-5 sm:left-auto sm:items-end">
            {toasts.map((toast) => (
                <ToastItem key={toast.id} toast={toast} onDismiss={() => dismiss(toast.id)} />
            ))}
        </div>
    );
}

function ToastItem({ toast, onDismiss }) {
    useEffect(() => {
        const timer = setTimeout(onDismiss, 4500);
        return () => clearTimeout(timer);
    }, []); // eslint-disable-line react-hooks/exhaustive-deps

    const success = toast.type === 'success';
    const Icon = success ? CheckCircle2 : XCircle;

    return (
        <div
            role="status"
            className={cn(
                'animate-toast-in pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border bg-white p-3.5 shadow-lg',
                success ? 'border-brand-200' : 'border-red-200',
            )}
        >
            <Icon className={cn('mt-0.5 h-5 w-5 shrink-0', success ? 'text-brand-600' : 'text-red-600')} />
            <p className="min-w-0 flex-1 text-sm font-medium break-words text-slate-700">{toast.message}</p>
            <button type="button" onClick={onDismiss} className="text-slate-400 hover:text-slate-600" aria-label="Dismiss">
                <X className="h-4 w-4" />
            </button>
        </div>
    );
}
