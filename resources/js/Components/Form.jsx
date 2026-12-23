import { useEffect, useId, useState } from 'react';
import { ImagePlus, X } from 'lucide-react';
import SearchSelect from '@/Components/SearchSelect';
import { cn } from '@/lib/utils';

const fieldBase =
    'block w-full rounded-lg border bg-white px-3 text-sm text-slate-800 placeholder:text-slate-400 transition ' +
    'focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 disabled:bg-slate-50 disabled:text-slate-500';

export function fieldClasses(error, extra) {
    return cn(fieldBase, error ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20' : 'border-slate-200', extra);
}

export function Label({ htmlFor, required, children, className }) {
    return (
        <label htmlFor={htmlFor} className={cn('mb-1.5 block text-sm font-medium text-slate-700', className)}>
            {children}
            {required && <span className="ml-0.5 text-red-500">*</span>}
        </label>
    );
}

export function InputError({ message, className }) {
    if (!message) return null;
    return <p className={cn('mt-1.5 text-xs font-medium text-red-600', className)}>{message}</p>;
}

/** Label + control + error + hint wrapper. */
export function Field({ label, required, error, hint, className, children, id }) {
    return (
        <div className={className}>
            {label && (
                <Label htmlFor={id} required={required}>
                    {label}
                </Label>
            )}
            {children}
            {hint && !error && <p className="mt-1.5 text-xs text-slate-500">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

export function TextInput({ label, required, error, hint, className, inputClassName, icon: Icon, ...props }) {
    const id = useId();
    return (
        <Field label={label} required={required} error={error} hint={hint} className={className} id={id}>
            <div className="relative">
                {Icon && <Icon className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />}
                <input
                    id={id}
                    required={required}
                    aria-invalid={!!error}
                    className={fieldClasses(error, cn('h-10', Icon && 'pl-9', inputClassName))}
                    {...props}
                />
            </div>
        </Field>
    );
}

/**
 * An 11-digit Bangladeshi mobile number (01XXXXXXXXX). Only digits can be typed,
 * at most 11; onChange receives the cleaned number as a string.
 */
export function PhoneInput({ onChange, hint = 'Bangladeshi mobile number, 11 digits.', ...props }) {
    return (
        <TextInput
            type="tel"
            inputMode="numeric"
            autoComplete="tel-national"
            maxLength={11}
            pattern="01[3-9][0-9]{8}"
            title="11-digit Bangladeshi mobile number, e.g. 01712345678"
            placeholder="01XXXXXXXXX"
            hint={hint}
            onChange={(e) => onChange(toPhoneDigits(e.target.value))}
            {...props}
        />
    );
}

/** Keeps only digits; a pasted +880 or 880 prefix becomes the local 0. */
export function toPhoneDigits(value) {
    let digits = String(value).replace(/\D/g, '');
    if (digits.startsWith('880')) digits = digits.slice(2);
    return digits.slice(0, 11);
}

export function SelectInput({ label, required, error, hint, className, options = [], placeholder, searchable = false, ...props }) {
    const id = useId();

    if (searchable) {
        return (
            <Field label={label} required={required} error={error} hint={hint} className={className} id={id}>
                <SearchSelect
                    id={id}
                    options={options}
                    placeholder={placeholder}
                    invalid={!!error}
                    className={fieldClasses(error, 'h-10 disabled:bg-slate-50')}
                    {...props}
                />
            </Field>
        );
    }

    return (
        <Field label={label} required={required} error={error} hint={hint} className={className} id={id}>
            <select id={id} required={required} aria-invalid={!!error} className={fieldClasses(error, 'h-10 pr-8')} {...props}>
                {placeholder !== undefined && <option value="">{placeholder}</option>}
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </Field>
    );
}

export function TextArea({ label, required, error, hint, className, rows = 4, ...props }) {
    const id = useId();
    return (
        <Field label={label} required={required} error={error} hint={hint} className={className} id={id}>
            <textarea id={id} rows={rows} required={required} aria-invalid={!!error} className={fieldClasses(error, 'py-2.5')} {...props} />
        </Field>
    );
}

/** Accessible on/off switch. */
export function Toggle({ label, description, checked, onChange, error, disabled }) {
    const id = useId();
    return (
        <div>
            <div className="flex items-start justify-between gap-4">
                <div className="min-w-0">
                    <label htmlFor={id} className="text-sm font-medium text-slate-700">
                        {label}
                    </label>
                    {description && <p className="text-xs text-slate-500">{description}</p>}
                </div>
                <button
                    id={id}
                    type="button"
                    role="switch"
                    aria-checked={checked}
                    disabled={disabled}
                    onClick={() => onChange(!checked)}
                    className={cn(
                        'relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-50',
                        checked ? 'bg-brand-600' : 'bg-slate-300',
                    )}
                >
                    <span className={cn('absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform', checked && 'translate-x-5')} />
                </button>
            </div>
            <InputError message={error} />
        </div>
    );
}

/** Image picker with live preview of the new file or the current image. */
export function ImageInput({
    label,
    error,
    hint,
    currentUrl,
    onChange,
    value,
    aspect = 'aspect-video',
    className,
    accept = 'image/png,image/jpeg,image/webp',
}) {
    const id = useId();
    const [preview, setPreview] = useState(null);

    useEffect(() => {
        if (!(value instanceof File)) {
            setPreview(null);
            return undefined;
        }
        const url = URL.createObjectURL(value);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [value]);

    const shown = preview || currentUrl;

    return (
        <Field label={label} error={error} hint={hint ?? 'JPG, PNG or WEBP, max 2MB'} className={className} id={id}>
            <label
                htmlFor={id}
                className={cn(
                    'group relative flex w-full cursor-pointer items-center justify-center overflow-hidden rounded-lg border-2 border-dashed bg-slate-50 transition hover:border-brand-400 hover:bg-brand-50/50',
                    error ? 'border-red-300' : 'border-slate-200',
                    aspect,
                )}
            >
                {shown ? (
                    <img src={shown} alt="" className="h-full w-full object-contain" />
                ) : (
                    <span className="flex flex-col items-center gap-1 p-4 text-center text-slate-400 group-hover:text-brand-600">
                        <ImagePlus className="h-7 w-7" />
                        <span className="text-xs font-medium">Click to upload</span>
                    </span>
                )}
                <input id={id} type="file" accept={accept} className="sr-only" onChange={(e) => onChange(e.target.files?.[0] ?? null)} />
            </label>
            {preview && (
                <button
                    type="button"
                    onClick={() => onChange(null)}
                    className="mt-2 inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-red-600"
                >
                    <X className="h-3.5 w-3.5" /> Remove new image
                </button>
            )}
        </Field>
    );
}
