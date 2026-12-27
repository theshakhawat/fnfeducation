import { useState } from 'react';
import { Globe } from 'lucide-react';
import { cn } from '@/lib/utils';

/** A small country flag, or a globe when the country is unknown or its flag does not load. */
export default function CountryFlag({ code, className }) {
    const [failedCode, setFailedCode] = useState(null);
    const country = code?.toLowerCase();

    if (!country || !/^[a-z]{2}$/.test(country) || failedCode === country) {
        return <Globe className={cn('h-4 w-5 shrink-0 text-slate-400', className)} aria-hidden="true" />;
    }

    return (
        <img
            src={`https://flagcdn.com/w40/${country}.png`}
            alt=""
            loading="lazy"
            onError={() => setFailedCode(country)}
            className={cn('h-3.5 w-5 shrink-0 rounded-[2px] object-cover ring-1 ring-slate-200', className)}
        />
    );
}
