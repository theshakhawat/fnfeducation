import { cn } from '@/lib/utils';

/** Responsive table: scrolls horizontally on small screens instead of overflowing the page. */
export function Table({ children, className }) {
    return (
        <div className="w-full overflow-x-auto">
            <table className={cn('w-full min-w-[640px] text-left text-sm', className)}>{children}</table>
        </div>
    );
}

export function THead({ children }) {
    return (
        <thead className="border-b border-slate-100 bg-slate-50/70 text-xs font-semibold tracking-wide text-slate-500 uppercase">
            <tr>{children}</tr>
        </thead>
    );
}

export function Th({ children, className }) {
    return <th className={cn('px-4 py-3 whitespace-nowrap first:pl-4 sm:first:pl-6 last:pr-4 sm:last:pr-6', className)}>{children}</th>;
}

export function TBody({ children }) {
    return <tbody className="divide-y divide-slate-100">{children}</tbody>;
}

export function Tr({ children, className, ...props }) {
    return (
        <tr className={cn('transition-colors hover:bg-brand-50/40', className)} {...props}>
            {children}
        </tr>
    );
}

export function Td({ children, className }) {
    return <td className={cn('px-4 py-3 align-middle text-slate-700 first:pl-4 sm:first:pl-6 last:pr-4 sm:last:pr-6', className)}>{children}</td>;
}
