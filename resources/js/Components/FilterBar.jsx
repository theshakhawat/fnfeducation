import { useEffect, useRef, useState } from 'react';
import { router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * Server-side search + filters. Keeps values in the query string.
 * `selects`: [{ name, placeholder, options: [{value,label}] }]
 */
export default function FilterBar({ url, filters = {}, selects = [], searchPlaceholder = 'Search…' }) {
    const [values, setValues] = useState({ search: filters.search ?? '', ...pick(filters, selects) });
    const firstRender = useRef(true);

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return undefined;
        }

        const timer = setTimeout(() => {
            const query = Object.fromEntries(Object.entries(values).filter(([, value]) => value !== '' && value !== null));
            router.get(url, query, { preserveState: true, preserveScroll: true, replace: true });
        }, 350);

        return () => clearTimeout(timer);
    }, [values]); // eslint-disable-line react-hooks/exhaustive-deps

    const set = (name, value) => setValues((current) => ({ ...current, [name]: value }));
    const hasFilters = Object.values(values).some((value) => value !== '' && value !== null);

    return (
        <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:flex-wrap sm:items-center sm:px-6">
            <div className="relative w-full sm:max-w-xs sm:flex-1">
                <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input
                    type="search"
                    value={values.search}
                    onChange={(e) => set('search', e.target.value)}
                    placeholder={searchPlaceholder}
                    className="h-10 w-full rounded-lg border border-slate-200 bg-white pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 focus:outline-none"
                />
            </div>
            <div className="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap">
                {selects.map((select) => (
                    <select
                        key={select.name}
                        value={values[select.name] ?? ''}
                        onChange={(e) => set(select.name, e.target.value)}
                        className="h-10 min-w-0 rounded-lg border border-slate-200 bg-white px-3 pr-8 text-sm text-slate-700 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 focus:outline-none sm:w-44"
                    >
                        <option value="">{select.placeholder}</option>
                        {select.options.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                ))}
            </div>
            {hasFilters && (
                <button
                    type="button"
                    onClick={() => setValues(Object.fromEntries(Object.keys(values).map((key) => [key, ''])))}
                    className={cn('inline-flex items-center gap-1 self-start text-sm font-medium text-slate-500 hover:text-brand-700 sm:self-center')}
                >
                    <X className="h-4 w-4" /> Clear
                </button>
            )}
        </div>
    );
}

function pick(filters, selects) {
    return Object.fromEntries(selects.map((select) => [select.name, filters[select.name] ?? '']));
}
