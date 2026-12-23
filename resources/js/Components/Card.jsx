import { cn } from '@/lib/utils';

export default function Card({ className, children, ...props }) {
    return (
        <div className={cn('rounded-xl border border-slate-200/80 bg-white shadow-sm', className)} {...props}>
            {children}
        </div>
    );
}

export function CardHeader({ title, description, action, className }) {
    return (
        <div className={cn('flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-6', className)}>
            <div className="min-w-0">
                <h3 className="text-base font-semibold text-slate-900">{title}</h3>
                {description && <p className="mt-0.5 text-sm text-slate-500">{description}</p>}
            </div>
            {action}
        </div>
    );
}

export function CardBody({ className, children }) {
    return <div className={cn('p-4 sm:p-6', className)}>{children}</div>;
}
