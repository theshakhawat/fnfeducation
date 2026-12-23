import { useEffect } from 'react';
import { createPortal } from 'react-dom';
import { AlertTriangle } from 'lucide-react';
import Button from '@/Components/Button';
import { cn } from '@/lib/utils';

export default function Modal({ show, onClose, children, maxWidth = 'max-w-md' }) {
    useEffect(() => {
        if (!show) return undefined;

        const onKey = (e) => e.key === 'Escape' && onClose();
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', onKey);

        return () => {
            document.body.style.overflow = previousOverflow;
            document.removeEventListener('keydown', onKey);
        };
    }, [show, onClose]);

    if (!show) return null;

    return createPortal(
        <div className="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
            <div className="animate-fade-in absolute inset-0 bg-slate-900/50 backdrop-blur-[2px]" onClick={onClose} />
            <div className={cn('animate-toast-in relative w-full rounded-2xl bg-white shadow-xl', maxWidth)}>{children}</div>
        </div>,
        document.body,
    );
}

export function ConfirmDialog({
    show,
    onClose,
    onConfirm,
    title = 'Are you sure?',
    message = 'This action cannot be undone.',
    confirmText = 'Delete',
    processing = false,
}) {
    return (
        <Modal show={show} onClose={processing ? () => {} : onClose}>
            <div className="p-6">
                <div className="flex gap-4">
                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
                        <AlertTriangle className="h-5 w-5" />
                    </span>
                    <div className="min-w-0">
                        <h3 className="text-base font-semibold text-slate-900">{title}</h3>
                        <p className="mt-1 text-sm text-slate-500">{message}</p>
                    </div>
                </div>
                <div className="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button variant="secondary" onClick={onClose} disabled={processing}>
                        Cancel
                    </Button>
                    <Button variant="danger" onClick={onConfirm} loading={processing}>
                        {confirmText}
                    </Button>
                </div>
            </div>
        </Modal>
    );
}
