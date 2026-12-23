import { Link } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { cn } from '@/lib/utils';

const variants = {
    primary: 'bg-brand-600 text-white hover:bg-brand-700 focus-visible:ring-brand-500 shadow-sm',
    secondary: 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 focus-visible:ring-brand-500',
    danger: 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500 shadow-sm',
    ghost: 'text-slate-600 hover:bg-slate-100 focus-visible:ring-brand-500',
    soft: 'bg-brand-50 text-brand-700 hover:bg-brand-100 focus-visible:ring-brand-500',
};

const sizes = {
    sm: 'h-8 px-3 text-xs gap-1.5',
    md: 'h-10 px-4 text-sm gap-2',
    lg: 'h-11 px-5 text-sm gap-2',
    xl: 'h-12 px-7 text-sm gap-2',
    icon: 'h-9 w-9 justify-center',
};

export default function Button({
    as,
    href,
    external = false,
    variant = 'primary',
    size = 'md',
    pill = false,
    loading = false,
    disabled = false,
    className,
    children,
    type = 'button',
    ...props
}) {
    const classes = cn(
        'inline-flex shrink-0 items-center justify-center font-medium whitespace-nowrap transition-colors',
        pill ? 'rounded-full' : 'rounded-lg',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-60',
        variants[variant],
        sizes[size],
        className,
    );

    if (href && external) {
        return (
            <a href={href} target="_blank" rel="noopener noreferrer" className={classes} {...props}>
                {children}
            </a>
        );
    }

    if (href) {
        return (
            <Link href={href} as={as} className={classes} {...props}>
                {children}
            </Link>
        );
    }

    return (
        <button type={type} className={classes} disabled={disabled || loading} {...props}>
            {loading && <LoaderCircle className="h-4 w-4 animate-spin" />}
            {children}
        </button>
    );
}
