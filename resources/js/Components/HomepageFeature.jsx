import { useState } from 'react';
import { router } from '@inertiajs/react';
import Badge from '@/Components/Badge';
import { TextInput, Toggle } from '@/Components/Form';
import { cn } from '@/lib/utils';

/**
 * On/off switch for a table row: shows the record in its homepage section or hides it from there.
 * `url` is the PATCH endpoint, e.g. /admin/universities/3/featured.
 */
export function FeaturedSwitch({ record, url, limitReached, maxFeatured, noun, label = record.name }) {
    const [processing, setProcessing] = useState(false);
    const on = record.is_featured;
    const blocked = !on && limitReached;
    const title = on ? 'Shown on homepage — click to hide' : blocked ? `The homepage already shows ${maxFeatured} ${noun}` : 'Click to show on homepage';

    const toggle = () =>
        router.patch(url, {}, { preserveScroll: true, onStart: () => setProcessing(true), onFinish: () => setProcessing(false) });

    return (
        <div className="flex items-center gap-2">
            <button
                type="button"
                role="switch"
                aria-checked={on}
                aria-label={`Show ${label} on homepage`}
                title={title}
                onClick={toggle}
                disabled={blocked || processing}
                className={cn(
                    'relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-40',
                    on ? 'bg-brand-600' : 'bg-slate-300',
                )}
            >
                <span className={cn('absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform', on && 'translate-x-5')} />
            </button>
            {on && !record.is_active && <Badge tone="gray">Hidden while inactive</Badge>}
        </div>
    );
}

/** "Show on homepage" toggle plus its order, for create/edit forms. */
export function FeaturedFields({ data, setData, errors, wasFeatured, featuredCount, maxFeatured, sectionName }) {
    return (
        <>
            <Toggle
                label="Show on homepage"
                description={`In the "${sectionName}" section (${featuredCount}/${maxFeatured} used).`}
                checked={data.is_featured}
                onChange={(value) => setData('is_featured', value)}
                disabled={!data.is_featured && !wasFeatured && featuredCount >= maxFeatured}
                error={errors.is_featured}
            />
            {data.is_featured && (
                <TextInput
                    label="Homepage order"
                    type="number"
                    min="0"
                    value={data.featured_order}
                    onChange={(e) => setData('featured_order', e.target.value)}
                    error={errors.featured_order}
                    hint="Lower numbers are shown first."
                />
            )}
        </>
    );
}
