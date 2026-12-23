import { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

export default function Dropdown({ trigger, children, align = 'right', width = 'w-56' }) {
    const [open, setOpen] = useState(false);
    const ref = useRef(null);

    useEffect(() => {
        if (!open) return undefined;

        const onClick = (e) => ref.current && !ref.current.contains(e.target) && setOpen(false);
        const onKey = (e) => e.key === 'Escape' && setOpen(false);
        document.addEventListener('mousedown', onClick);
        document.addEventListener('keydown', onKey);

        return () => {
            document.removeEventListener('mousedown', onClick);
            document.removeEventListener('keydown', onKey);
        };
    }, [open]);

    return (
        <div className="relative" ref={ref}>
            <div onClick={() => setOpen((value) => !value)}>{trigger}</div>
            {open && (
                <div
                    className={cn(
                        'animate-toast-in absolute z-50 mt-2 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-lg',
                        align === 'right' ? 'right-0' : 'left-0',
                        width,
                    )}
                    onClick={() => setOpen(false)}
                >
                    {children}
                </div>
            )}
        </div>
    );
}
